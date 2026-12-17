<?php

declare(strict_types=1);

namespace App\Shifts\Application;

use App\Shared\Domain\Month;

/** Read side for screens, bypasses the entities. */
interface ShiftQuery
{
    /** @return list<ShiftView> shifts started in this month, in time order */
    public function inMonth(Month $month, ?string $personId = null): array;

    /** @return list<ShiftView> shifts started in [$from, $to), in time order */
    public function startedBetween(\DateTimeImmutable $from, \DateTimeImmutable $to, ?string $personId = null): array;

    /** @return list<ShiftView> */
    public function open(?string $personId = null): array;

    /** @return list<string> ids of people who had a shift that day */
    public function personsWithShiftOn(string $date): array;

    /** @return array<string, TimesheetState> keyed by person id; open timesheets may be missing */
    public function timesheets(Month $month): array;
}
