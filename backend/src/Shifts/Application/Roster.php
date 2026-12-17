<?php

declare(strict_types=1);

namespace App\Shifts\Application;

use App\Absences\Contract\AbsenceCalendar;
use App\Identity\Contract\PersonDirectory;
use App\Shared\Domain\CompanyTime;
use Psr\Clock\ClockInterface;

/** Who should work today by the crew schedule. */
final readonly class Roster
{
    private const int MISSING_AFTER_MINUTES = 30;

    public function __construct(
        private ShiftQuery $shifts,
        private PersonDirectory $people,
        private AbsenceCalendar $absences,
        private ClockInterface $clock,
    ) {
    }

    /** @return list<RosterEntry> */
    public function today(?string $crewId = null): array
    {
        $now = $this->clock->now();
        $today = CompanyTime::date($now);
        $weekday = (int) CompanyTime::local($now)->format('N');
        $came = $this->shifts->personsWithShiftOn($today);
        $absent = $this->absences->absentOn($today);

        $entries = [];
        foreach ($this->people->all($crewId) as $person) {
            if (!$person->active || !$person->isWorker() || null === $person->workStart || !\in_array($weekday, $person->workDays, true)) {
                continue;
            }
            $late = new RosterEntry($person, RosterEntry::WAITING)->minutesLate($now);
            $entries[] = new RosterEntry($person, match (true) {
                \in_array($person->id, $came, true) => RosterEntry::CAME,
                \in_array($person->id, $absent, true) => RosterEntry::ABSENT,
                $late >= self::MISSING_AFTER_MINUTES => RosterEntry::MISSING,
                default => RosterEntry::WAITING,
            });
        }

        return $entries;
    }
}
