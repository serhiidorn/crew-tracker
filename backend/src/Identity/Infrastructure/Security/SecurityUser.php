<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\Contract\AuthenticatedPerson;
use App\Identity\Domain\Role;
use Symfony\Component\Security\Core\User\EquatableInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

final readonly class SecurityUser implements UserInterface, PasswordAuthenticatedUserInterface, EquatableInterface, AuthenticatedPerson
{
    /** @param non-empty-string $identifier login in the admin panel, person id in the Mini App */
    public function __construct(
        private string $identifier,
        private string $id,
        private Role $role,
        private ?string $crewId,
        private ?string $passwordHash = null,
    ) {
    }

    public function personId(): string
    {
        return $this->id;
    }

    public function isOwner(): bool
    {
        return Role::Owner === $this->role;
    }

    public function visibleCrewId(): ?string
    {
        // Person guarantees a crew for everyone but the owner. Failing here must never widen access.
        return $this->isOwner() ? null : ($this->crewId ?? throw new \LogicException('A non-owner without a crew'));
    }

    public function getRoles(): array
    {
        return ['ROLE_'.strtoupper($this->role->value)];
    }

    public function getPassword(): ?string
    {
        return $this->passwordHash;
    }

    public function getUserIdentifier(): string
    {
        return $this->identifier;
    }

    /** A changed role, crew or password ends the open session. */
    public function isEqualTo(UserInterface $user): bool
    {
        return $user == $this;
    }
}
