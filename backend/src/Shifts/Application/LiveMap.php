<?php

declare(strict_types=1);

namespace App\Shifts\Application;

use App\Identity\Contract\AuthenticatedPerson;
use App\Identity\Contract\PersonDirectory;
use App\Sites\Contract\SiteDirectory;
use App\Sites\Contract\SiteInfo;

/** Who is on shift now and where their last mark was. There is no continuous tracking. */
final readonly class LiveMap
{
    public function __construct(private ShiftQuery $shifts, private PersonDirectory $people, private SiteDirectory $sites)
    {
    }

    /**
     * @return array{
     *     sites: list<SiteInfo>,
     *     people: list<array{personId: string, name: string, crewName: ?string, shift: ShiftView}>
     * }
     */
    public function now(AuthenticatedPerson $viewer): array
    {
        $visible = $this->people->all($viewer->visibleCrewId());

        $people = [];
        foreach ($this->shifts->open() as $shift) {
            $person = $visible[$shift->personId] ?? null;
            if (null !== $person) {
                $people[] = ['personId' => $person->id, 'name' => $person->name, 'crewName' => $person->crewName, 'shift' => $shift];
            }
        }

        return [
            'sites' => array_values(array_filter($this->sites->all(), static fn (SiteInfo $site): bool => $site->active)),
            'people' => $people,
        ];
    }
}
