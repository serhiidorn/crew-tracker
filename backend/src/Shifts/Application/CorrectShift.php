<?php

declare(strict_types=1);

namespace App\Shifts\Application;

use App\Identity\Contract\AuthenticatedPerson;
use App\Identity\Contract\PersonDirectory;
use App\Shared\Application\AuditLog;
use App\Shared\Application\EventPublisher;
use App\Shared\Application\Transaction;
use App\Shared\Domain\CompanyTime;
use App\Shared\Domain\NotFound;
use App\Shared\Domain\RuleViolation;
use App\Shifts\Contract\ShiftsChanged;
use App\Shifts\Domain\Shift;
use App\Sites\Contract\SiteDirectory;
use Psr\Clock\ClockInterface;

/** The foreman or the owner corrects a shift or enters a whole one. Always with a reason and an audit record. */
final readonly class CorrectShift
{
    public function __construct(
        private ShiftRepository $shifts,
        private PersonDirectory $people,
        private SiteDirectory $sites,
        private Transaction $transaction,
        private EventPublisher $events,
        private AuditLog $audit,
        private ClockInterface $clock,
    ) {
    }

    public function correct(
        AuthenticatedPerson $actor,
        string $shiftId,
        \DateTimeImmutable $startedAt,
        \DateTimeImmutable $finishedAt,
        string $reason,
    ): void {
        $personId = $this->load($shiftId)->personId;
        $person = $this->people->getVisibleTo($actor, $personId);

        $this->transaction->run(function () use ($actor, $person, $shiftId, $startedAt, $finishedAt, $reason): void {
            $this->shifts->lockPerson($person->id);
            $shift = $this->load($shiftId);
            $before = self::period($shift);
            $this->shifts->timesheet($person->id, $shift->month())->assertEditable();

            $shift->correct($startedAt, $finishedAt, $reason, $this->clock->now());
            $this->store($shift);

            $this->audit->record($actor->personId(), 'shift_corrected', \sprintf(
                '%s: %s → %s. Причина: %s', $person->name, $before, self::period($shift), $shift->correctionReason(),
            ));
        });
    }

    public function enter(
        AuthenticatedPerson $actor,
        string $shiftId,
        string $personId,
        string $siteId,
        \DateTimeImmutable $startedAt,
        \DateTimeImmutable $finishedAt,
        string $reason,
    ): void {
        $person = $this->people->getVisibleTo($actor, $personId);
        $site = $this->sites->get($siteId);

        $this->transaction->run(function () use ($actor, $person, $site, $shiftId, $startedAt, $finishedAt, $reason): void {
            $this->shifts->lockPerson($person->id);
            if (null !== $this->shifts->find($shiftId)) {
                return;
            }
            $shift = Shift::enterManually($shiftId, $person->id, $site->id, $startedAt, $finishedAt, $reason, $this->clock->now());
            $this->store($shift);

            $this->audit->record($actor->personId(), 'shift_entered', \sprintf(
                '%s, %s: %s. Причина: %s', $person->name, $site->name, self::period($shift), $shift->correctionReason(),
            ));
        });
    }

    private function load(string $shiftId): Shift
    {
        return $this->shifts->find($shiftId) ?? throw new NotFound('shift_not_found', 'Зміну не знайдено');
    }

    private function store(Shift $shift): void
    {
        // A correction may move the shift to another month, which must be open as well.
        $this->shifts->timesheet($shift->personId, $shift->month())->assertEditable();
        if ($this->shifts->overlaps($shift)) {
            throw new RuleViolation('shift_overlaps', 'На цей час уже є інша зміна');
        }
        $this->shifts->save($shift);
        $this->events->publish(new ShiftsChanged($shift->personId));
    }

    private static function period(Shift $shift): string
    {
        $finish = $shift->finishMark();

        return CompanyTime::local($shift->start()->at)->format('d.m.Y H:i').'–'
            .(null === $finish ? 'не завершено' : CompanyTime::local($finish->at)->format('H:i'));
    }
}
