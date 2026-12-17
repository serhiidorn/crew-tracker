<?php

declare(strict_types=1);

namespace App\Shifts\Application;

use App\Shared\Domain\Month;
use App\Shifts\Domain\Shift;
use App\Shifts\Domain\Timesheet;

interface ShiftRepository
{
    /** Serialises changes to one person's shifts and timesheet until the transaction ends. */
    public function lockPerson(string $personId): void;

    public function find(string $shiftId): ?Shift;

    public function openShiftOf(string $personId): ?Shift;

    /** Whether the person has another shift at the same time. */
    public function overlaps(Shift $shift): bool;

    public function save(Shift $shift): void;

    public function hasOpenShiftIn(string $personId, Month $month): bool;

    public function timesheet(string $personId, Month $month): Timesheet;

    public function saveTimesheet(Timesheet $timesheet): void;
}
