<?php

declare(strict_types=1);

namespace App\Shifts\Contract;

/** Worked time for payroll. */
interface WorkedTime
{
    /** @return list<WorkedShift> finished shifts that started before $before */
    public function finishedBefore(\DateTimeImmutable $before, ?string $personId = null): array;

    /** The person's last approved month, Y-m. Amounts up to its end are frozen. */
    public function lastApprovedMonth(string $personId): ?string;
}
