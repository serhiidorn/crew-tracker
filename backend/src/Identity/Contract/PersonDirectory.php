<?php

declare(strict_types=1);

namespace App\Identity\Contract;

interface PersonDirectory
{
    /** @throws \App\Shared\Domain\NotFound */
    public function get(string $personId): PersonInfo;

    /**
     * The person, if visible to the viewer. Other crews do not exist for a foreman.
     *
     * @throws \App\Shared\Domain\NotFound
     */
    public function getVisibleTo(AuthenticatedPerson $viewer, string $personId): PersonInfo;

    /**
     * @param string|null $crewId null for the whole company
     *
     * @return array<string, PersonInfo> keyed by id, ordered by name
     */
    public function all(?string $crewId = null): array;

    /**
     * The foreman of the person's crew and the owners.
     *
     * @return list<PersonInfo>
     */
    public function supervisorsOf(string $personId): array;
}
