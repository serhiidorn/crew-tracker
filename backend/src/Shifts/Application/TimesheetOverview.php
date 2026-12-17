<?php

declare(strict_types=1);

namespace App\Shifts\Application;

use App\Identity\Contract\AuthenticatedPerson;
use App\Identity\Contract\PersonDirectory;
use App\Shared\Domain\Month;

final readonly class TimesheetOverview
{
    public function __construct(private ShiftQuery $shifts, private PersonDirectory $people)
    {
    }

    /** @return list<TimesheetRow> active workers plus anyone who had shifts in the month */
    public function month(AuthenticatedPerson $viewer, Month $month): array
    {
        $byPerson = [];
        foreach ($this->shifts->inMonth($month) as $shift) {
            $byPerson[$shift->personId][] = $shift;
        }
        $states = $this->shifts->timesheets($month);

        $rows = [];
        foreach ($this->people->all($viewer->visibleCrewId()) as $person) {
            $shifts = $byPerson[$person->id] ?? [];
            if ([] === $shifts && (!$person->active || !$person->isWorker())) {
                continue;
            }
            $days = [];
            foreach ($shifts as $shift) {
                $days[$shift->date] = ($days[$shift->date] ?? 0) + ($shift->minutes ?? 0);
            }
            $state = $states[$person->id] ?? new TimesheetState();
            $rows[] = new TimesheetRow(
                $person->id,
                $person->name,
                $person->crewName,
                $state->status,
                $state->note,
                array_sum($days),
                \count($shifts),
                \count(array_filter($shifts, static fn (ShiftView $shift): bool => $shift->needsAttention())),
                array_any($shifts, static fn (ShiftView $shift): bool => null === $shift->finishedAt),
                $days,
            );
        }

        return $rows;
    }
}
