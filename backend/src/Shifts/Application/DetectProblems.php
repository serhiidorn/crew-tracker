<?php

declare(strict_types=1);

namespace App\Shifts\Application;

use App\Shared\Application\EventPublisher;
use App\Shared\Application\Transaction;
use App\Shared\Domain\CompanyTime;
use App\Shifts\Contract\ShiftLeftOpen;
use App\Shifts\Contract\WorkerMissing;
use Psr\Clock\ClockInterface;

/** Every minute looks for shifts left open and people who did not show up. Reports each case once. */
final readonly class DetectProblems
{
    private const string LEFT_OPEN_AFTER = '-14 hours';
    /** Later the alert is useless, and a server that was down must not send stale ones. */
    private const int MISSING_UNTIL_MINUTES = 240;

    public function __construct(
        private ShiftQuery $shifts,
        private Roster $roster,
        private AlertLog $alerts,
        private Transaction $transaction,
        private EventPublisher $events,
        private ClockInterface $clock,
    ) {
    }

    public function run(): void
    {
        $this->findLeftOpen();
        $this->findMissing();
    }

    private function findLeftOpen(): void
    {
        $limit = $this->clock->now()->modify(self::LEFT_OPEN_AFTER);
        foreach ($this->shifts->open() as $shift) {
            $startedAt = new \DateTimeImmutable($shift->startedAt);
            if ($startedAt < $limit) {
                $this->raise('left_open', $shift->id, new ShiftLeftOpen($shift->id, $shift->personId, $startedAt));
            }
        }
    }

    private function findMissing(): void
    {
        $now = $this->clock->now();
        $today = CompanyTime::date($now);
        foreach ($this->roster->today() as $entry) {
            $late = $entry->minutesLate($now);
            if (RosterEntry::MISSING === $entry->state && $late < self::MISSING_UNTIL_MINUTES) {
                $this->raise('missing', $entry->person->id.':'.$today, new WorkerMissing($entry->person->id, $today));
            }
        }
    }

    private function raise(string $kind, string $subject, ShiftLeftOpen|WorkerMissing $event): void
    {
        $this->transaction->run(function () use ($kind, $subject, $event): void {
            if ($this->alerts->raiseOnce($kind, $subject)) {
                $this->events->publish($event);
            }
        });
    }
}
