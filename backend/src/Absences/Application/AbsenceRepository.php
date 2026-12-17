<?php

declare(strict_types=1);

namespace App\Absences\Application;

use App\Absences\Domain\AbsenceRequest;

interface AbsenceRepository
{
    /** Locks the request until the transaction ends. */
    public function find(string $requestId): ?AbsenceRequest;

    /** Serialises requests of one person until the transaction ends. */
    public function lockPerson(string $personId): void;

    /** Whether a pending or approved request already covers part of this period. */
    public function overlaps(AbsenceRequest $request): bool;

    public function save(AbsenceRequest $request): void;

    /**
     * @param string|null $personId null for everyone
     *
     * @return list<AbsenceRequest> latest dates first
     */
    public function latest(?string $personId = null): array;
}
