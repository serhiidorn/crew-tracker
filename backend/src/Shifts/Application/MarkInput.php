<?php

declare(strict_types=1);

namespace App\Shifts\Application;

use App\Shifts\Domain\Coordinates;
use App\Shifts\Domain\GpsReading;

/** A mark sent by the phone. The phone generates $shiftId, so a repeated request is recognised by it. */
final readonly class MarkInput
{
    public function __construct(
        public string $personId,
        public string $shiftId,
        public float $latitude,
        public float $longitude,
        public ?float $accuracyMeters,
        public \DateTimeImmutable $markedAt,
        public \DateTimeImmutable $sentAt,
    ) {
    }

    public function reading(): GpsReading
    {
        return new GpsReading(new Coordinates($this->latitude, $this->longitude), $this->accuracyMeters);
    }
}
