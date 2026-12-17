<?php

declare(strict_types=1);

namespace App\Shifts\Application;

final readonly class TimesheetRow
{
    /** @param array<string, int> $days minutes per day, Y-m-d */
    public function __construct(
        public string $personId,
        public string $name,
        public ?string $crewName,
        public string $status,
        public ?string $note,
        public int $minutes,
        public int $shifts,
        public int $attention,
        public bool $hasOpenShift,
        public array $days,
    ) {
    }
}
