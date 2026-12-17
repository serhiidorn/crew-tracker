<?php

declare(strict_types=1);

namespace App\Shifts\Application;

final readonly class MarkView
{
    public function __construct(
        public string $presence,
        public ?int $distanceMeters,
        public ?int $accuracyMeters,
        public bool $deferred,
        public bool $clockSuspect,
        public ?string $deviceTime,
        public string $receivedAt,
        public ?float $latitude,
        public ?float $longitude,
    ) {
    }

    /** The foreman should take a look at this mark. */
    public function needsAttention(): bool
    {
        return \in_array($this->presence, ['off_site', 'uncertain'], true) || $this->clockSuspect;
    }
}
