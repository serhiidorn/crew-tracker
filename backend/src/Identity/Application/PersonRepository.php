<?php

declare(strict_types=1);

namespace App\Identity\Application;

use App\Identity\Domain\Crew;
use App\Identity\Domain\Invitation;
use App\Identity\Domain\Person;

interface PersonRepository
{
    public function find(string $personId): ?Person;

    public function findByTelegramId(int $telegramId): ?Person;

    public function save(Person $person): void;

    /** @throws \App\Shared\Domain\RuleViolation when the login is taken */
    public function saveCredentials(string $personId, string $login, ?string $passwordHash): void;

    /** @return list<Crew> */
    public function crews(): array;

    public function saveCrew(Crew $crew): void;

    /** Locks the invitation until the transaction ends, so one code cannot be used twice at once. */
    public function findInvitation(string $codeHash): ?Invitation;

    public function saveInvitation(Invitation $invitation): void;

    /** A new invitation makes the previous ones useless. */
    public function dropUnusedInvitations(string $personId): void;
}
