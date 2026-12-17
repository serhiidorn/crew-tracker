<?php

declare(strict_types=1);

namespace App\Identity\Domain;

use App\Shared\Domain\RuleViolation;

final class Person
{
    public function __construct(
        public readonly string $id,
        private string $name,
        private Role $role,
        private ?string $crewId,
        private ?int $telegramId = null,
        private bool $active = true,
    ) {
        $this->update($name, $role, $crewId, $active);
    }

    public function update(string $name, Role $role, ?string $crewId, bool $active): void
    {
        if ('' === trim($name)) {
            throw new RuleViolation('name_required', 'Вкажіть ім’я');
        }
        if (Role::Owner !== $role && null === $crewId) {
            throw new RuleViolation('crew_required', 'Оберіть бригаду');
        }
        $this->name = trim($name);
        $this->role = $role;
        $this->crewId = Role::Owner === $role ? null : $crewId;
        $this->active = $active;
    }

    public function linkTelegram(int $telegramId): void
    {
        if (!$this->active) {
            throw new RuleViolation('person_inactive', 'Доступ вимкнено, зверніться до власника');
        }
        $this->telegramId = $telegramId;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function role(): Role
    {
        return $this->role;
    }

    public function crewId(): ?string
    {
        return $this->crewId;
    }

    public function telegramId(): ?int
    {
        return $this->telegramId;
    }

    public function isActive(): bool
    {
        return $this->active;
    }
}
