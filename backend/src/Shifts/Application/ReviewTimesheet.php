<?php

declare(strict_types=1);

namespace App\Shifts\Application;

use App\Identity\Contract\AuthenticatedPerson;
use App\Identity\Contract\PersonDirectory;
use App\Shared\Application\AuditLog;
use App\Shared\Application\Transaction;
use App\Shared\Domain\CompanyTime;
use App\Shared\Domain\Month;
use App\Shifts\Domain\Timesheet;
use Psr\Clock\ClockInterface;

/** Timesheet workflow: the foreman submits, the owner approves or returns it with a reason. */
final readonly class ReviewTimesheet
{
    public function __construct(
        private ShiftRepository $shifts,
        private PersonDirectory $people,
        private Transaction $transaction,
        private AuditLog $audit,
        private ClockInterface $clock,
    ) {
    }

    public function submit(AuthenticatedPerson $actor, string $personId, Month $month): void
    {
        $this->change($actor, $personId, $month, 'timesheet_submitted', 'подано', function (Timesheet $sheet): void {
            $sheet->submit($this->clock->now(), $this->shifts->hasOpenShiftIn($sheet->personId, $sheet->month));
        });
    }

    public function approve(AuthenticatedPerson $actor, string $personId, Month $month): void
    {
        $this->change($actor, $personId, $month, 'timesheet_approved', 'затверджено', static function (Timesheet $sheet): void {
            $sheet->approve();
        });
    }

    public function reopen(AuthenticatedPerson $actor, string $personId, Month $month, string $reason): void
    {
        $this->change($actor, $personId, $month, 'timesheet_reopened', 'повернуто на виправлення', static function (Timesheet $sheet) use ($reason): void {
            $sheet->reopen($reason);
        });
    }

    /** @param \Closure(Timesheet): void $change */
    private function change(AuthenticatedPerson $actor, string $personId, Month $month, string $action, string $verb, \Closure $change): void
    {
        $person = $this->people->getVisibleTo($actor, $personId);

        $this->transaction->run(function () use ($actor, $person, $month, $action, $verb, $change): void {
            $this->shifts->lockPerson($person->id);
            $sheet = $this->shifts->timesheet($person->id, $month);
            $change($sheet);
            $this->shifts->saveTimesheet($sheet);

            $note = null === $sheet->note() ? '' : '. Причина: '.$sheet->note();
            $this->audit->record($actor->personId(), $action, \sprintf('Табель за %s, %s: %s%s', CompanyTime::show((string) $month), $person->name, $verb, $note));
        });
    }
}
