<?php

declare(strict_types=1);

namespace App\Shifts\Domain;

use App\Shared\Domain\CompanyTime;

/** Start or finish mark. The on-site decision is made once and never recalculated. */
final readonly class Mark
{
    public function __construct(
        public \DateTimeImmutable $at,
        public Presence $presence,
        public \DateTimeImmutable $receivedAt,
        public ?\DateTimeImmutable $deviceTime = null,
        public ?Coordinates $point = null,
        public ?float $accuracyMeters = null,
        public ?int $distanceMeters = null,
        public bool $deferred = false,
        public bool $clockSuspect = false,
    ) {
    }

    public static function take(GpsReading $reading, WorkZone $zone, MarkTiming $timing): self
    {
        return new self(
            at: $timing->effectiveTime(),
            presence: $zone->locate($reading),
            receivedAt: $timing->receivedAt,
            deviceTime: $timing->markedAt,
            point: $reading->point,
            accuracyMeters: $reading->accuracyMeters,
            distanceMeters: (int) round($zone->center->distanceTo($reading->point)),
            deferred: $timing->isDeferred(),
            clockSuspect: $timing->isClockSuspect(),
        );
    }

    public static function manual(\DateTimeImmutable $at, \DateTimeImmutable $now): self
    {
        return new self(CompanyTime::utc($at)->setMicrosecond(0), Presence::Manual, CompanyTime::utc($now)->setMicrosecond(0));
    }

    public function isSameTapAs(self $other): bool
    {
        return null !== $this->deviceTime && $this->deviceTime == $other->deviceTime;
    }
}
