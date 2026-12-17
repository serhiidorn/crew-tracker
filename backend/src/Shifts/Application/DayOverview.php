<?php

declare(strict_types=1);

namespace App\Shifts\Application;

use App\Identity\Contract\AuthenticatedPerson;
use App\Identity\Contract\PersonDirectory;
use App\Shared\Domain\CompanyTime;
use Psr\Clock\ClockInterface;

/** Everything the first screen of the admin panel needs: today's state and the last weeks. */
final readonly class DayOverview
{
    private const int HISTORY_DAYS = 28;
    private const string LEFT_OPEN_AFTER = '-14 hours';

    public function __construct(
        private ShiftQuery $shifts,
        private PersonDirectory $people,
        private Roster $roster,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return array{
     *     onShift: int,
     *     roster: list<array{personId: string, name: string, crewName: ?string, state: string}>,
     *     attention: list<array{personId: string, name: string, problem: string, shift: ShiftView}>,
     *     days: list<array{date: string, minutes: int, people: int}>
     * }
     */
    public function today(AuthenticatedPerson $viewer): array
    {
        $now = $this->clock->now();
        $midnight = CompanyTime::local($now)->setTime(0, 0);
        $people = $this->people->all($viewer->visibleCrewId());

        $days = [];
        for ($day = $midnight->modify('-'.self::HISTORY_DAYS.' days'); $day < $midnight; $day = $day->modify('+1 day')) {
            $days[$day->format('Y-m-d')] = ['minutes' => 0, 'people' => []];
        }
        $today = CompanyTime::date($now);
        $attention = [];
        foreach ($this->shifts->startedBetween($midnight->modify('-'.self::HISTORY_DAYS.' days'), $now) as $shift) {
            $person = $people[$shift->personId] ?? null;
            if (null === $person) {
                continue;
            }
            if (isset($days[$shift->date])) {
                $days[$shift->date]['minutes'] += $shift->minutes ?? 0;
                $days[$shift->date]['people'][$person->id] = true;
            }
            $problem = $this->problem($shift, $today, $now);
            if (null !== $problem) {
                $attention[] = ['personId' => $person->id, 'name' => $person->name, 'problem' => $problem, 'shift' => $shift];
            }
        }

        return [
            'onShift' => \count(array_filter($this->shifts->open(), static fn (ShiftView $shift): bool => isset($people[$shift->personId]))),
            'roster' => array_map(static fn (RosterEntry $entry): array => [
                'personId' => $entry->person->id,
                'name' => $entry->person->name,
                'crewName' => $entry->person->crewName,
                'state' => $entry->state,
            ], $this->roster->today($viewer->visibleCrewId())),
            'attention' => array_reverse($attention),
            'days' => array_map(
                static fn (string $date, array $day): array => ['date' => $date, 'minutes' => $day['minutes'], 'people' => \count($day['people'])],
                array_keys($days),
                $days,
            ),
        ];
    }

    /** A shift left open matters on any day, a doubtful mark only on the day it was made. */
    private function problem(ShiftView $shift, string $today, \DateTimeImmutable $now): ?string
    {
        if (null === $shift->finishedAt && new \DateTimeImmutable($shift->startedAt) < $now->modify(self::LEFT_OPEN_AFTER)) {
            return 'left_open';
        }
        if ($shift->date !== $today || !$shift->needsAttention()) {
            return null;
        }
        $presences = [$shift->start->presence, $shift->finish?->presence];

        return match (true) {
            \in_array('off_site', $presences, true) => 'off_site',
            \in_array('uncertain', $presences, true) => 'uncertain',
            default => 'clock',
        };
    }
}
