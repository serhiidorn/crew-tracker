<?php

declare(strict_types=1);

namespace App\Identity\Contract;

final readonly class PersonInfo
{
    /** @param list<int> $workDays ISO weekdays, 1-7 */
    public function __construct(
        public string $id,
        public string $name,
        public string $role,
        public ?string $crewId,
        public ?string $crewName,
        public bool $active,
        public ?string $workStart,
        public array $workDays,
        public ?int $telegramId,
    ) {
    }

    public function isWorker(): bool
    {
        return 'worker' === $this->role;
    }
}
