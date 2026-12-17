<?php

declare(strict_types=1);

namespace App\Absences\Contract;

interface AbsenceCalendar
{
    /**
     * @param string $date Y-m-d
     *
     * @return list<string> ids of people with an approved day off
     */
    public function absentOn(string $date): array;
}
