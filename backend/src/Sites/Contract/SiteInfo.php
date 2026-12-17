<?php

declare(strict_types=1);

namespace App\Sites\Contract;

final readonly class SiteInfo
{
    public function __construct(
        public string $id,
        public string $name,
        public string $address,
        public float $latitude,
        public float $longitude,
        public int $radiusMeters,
        public bool $active,
    ) {
    }
}
