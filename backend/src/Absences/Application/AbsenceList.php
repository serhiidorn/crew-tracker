<?php

declare(strict_types=1);

namespace App\Absences\Application;

use App\Identity\Contract\AuthenticatedPerson;
use App\Identity\Contract\PersonDirectory;

final readonly class AbsenceList
{
    public function __construct(private AbsenceRepository $absences, private PersonDirectory $people)
    {
    }

    /** @return list<AbsenceView> */
    public function own(string $personId): array
    {
        return array_map(AbsenceView::of(...), $this->absences->latest($personId));
    }

    /** @return list<array{name: string, crewName: ?string, request: AbsenceView}> */
    public function visibleTo(AuthenticatedPerson $viewer): array
    {
        $people = $this->people->all($viewer->visibleCrewId());
        $list = [];
        foreach ($this->absences->latest() as $request) {
            $person = $people[$request->personId] ?? null;
            if (null !== $person) {
                $list[] = ['name' => $person->name, 'crewName' => $person->crewName, 'request' => AbsenceView::of($request)];
            }
        }

        return $list;
    }
}
