<?php

declare(strict_types=1);

namespace App\Shifts\Application;

use App\Shared\Application\EventPublisher;
use App\Shared\Application\Transaction;
use App\Shared\Domain\NotFound;
use App\Shared\Domain\RuleViolation;
use App\Shifts\Contract\ShiftMarked;
use App\Shifts\Domain\Coordinates;
use App\Shifts\Domain\Mark;
use App\Shifts\Domain\MarkTiming;
use App\Shifts\Domain\Presence;
use App\Shifts\Domain\Shift;
use App\Shifts\Domain\WorkZone;
use App\Sites\Contract\SiteDirectory;
use App\Sites\Contract\SiteInfo;
use Psr\Clock\ClockInterface;

/** The worker starts and finishes a shift. Repeating the same request changes nothing and is not an error. */
final readonly class MarkShift
{
    public function __construct(
        private ShiftRepository $shifts,
        private SiteDirectory $sites,
        private Transaction $transaction,
        private EventPublisher $events,
        private ClockInterface $clock,
    ) {
    }

    public function start(MarkInput $input, string $siteId): void
    {
        $this->transaction->run(function () use ($input, $siteId): void {
            $this->shifts->lockPerson($input->personId);

            $existing = $this->shifts->find($input->shiftId);
            if (null !== $existing) {
                $this->assertOwn($existing, $input);

                return;
            }

            $site = $this->sites->get($siteId);
            if (!$site->active) {
                throw new RuleViolation('site_closed', 'Об’єкт закрито, оберіть інший');
            }
            $shift = new Shift($input->shiftId, $input->personId, $siteId, $this->take($input, $site));

            $this->shifts->timesheet($input->personId, $shift->month())->assertAcceptsMarks();
            if (null !== $this->shifts->openShiftOf($input->personId)) {
                throw new RuleViolation('shift_already_open', 'У вас уже є відкрита зміна');
            }
            if ($this->shifts->overlaps($shift)) {
                throw new RuleViolation('shift_overlaps', 'На цей час уже є інша зміна');
            }

            $this->shifts->save($shift);
            $this->publish($shift, $shift->start(), ShiftMarked::START);
        });
    }

    public function finish(MarkInput $input): void
    {
        $this->transaction->run(function () use ($input): void {
            $this->shifts->lockPerson($input->personId);

            $shift = $this->shifts->find($input->shiftId) ?? throw new NotFound('shift_not_found', 'Зміну не знайдено');
            $this->assertOwn($shift, $input);

            $mark = $this->take($input, $this->sites->get($shift->siteId));
            if (!$shift->finish($mark)) {
                return;
            }
            $this->shifts->timesheet($shift->personId, $shift->month())->assertAcceptsMarks();

            $this->shifts->save($shift);
            $this->publish($shift, $mark, ShiftMarked::FINISH);
        });
    }

    private function take(MarkInput $input, SiteInfo $site): Mark
    {
        return Mark::take(
            $input->reading(),
            new WorkZone(new Coordinates($site->latitude, $site->longitude), $site->radiusMeters),
            new MarkTiming($input->markedAt, $input->sentAt, $this->clock->now()),
        );
    }

    private function assertOwn(Shift $shift, MarkInput $input): void
    {
        if ($shift->personId !== $input->personId) {
            throw new NotFound('shift_not_found', 'Зміну не знайдено');
        }
    }

    /** @param ShiftMarked::START|ShiftMarked::FINISH $kind */
    private function publish(Shift $shift, Mark $mark, string $kind): void
    {
        $this->events->publish(new ShiftMarked(
            $shift->id,
            $shift->personId,
            $shift->siteId,
            $kind,
            $mark->at,
            Presence::OffSite === $mark->presence,
            $mark->distanceMeters,
            $mark->deferred,
        ));
    }
}
