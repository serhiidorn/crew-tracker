<?php

declare(strict_types=1);

namespace App\Shifts\Domain;

use App\Shared\Domain\RuleViolation;

final readonly class WorkZone
{
    public function __construct(public Coordinates $center, public int $radiusMeters)
    {
        if ($radiusMeters <= 0) {
            throw new RuleViolation('bad_radius', 'Радіус об’єкта має бути більшим за нуль');
        }
    }

    /**
     * The real position is somewhere inside the error circle around the reading.
     * Circle fully inside the zone: on site. Fully outside: off site. Otherwise GPS gives no answer.
     */
    public function locate(GpsReading $reading): Presence
    {
        if (null === $reading->accuracyMeters) {
            return Presence::Uncertain;
        }

        $distance = $this->center->distanceTo($reading->point);

        return match (true) {
            $distance + $reading->accuracyMeters <= $this->radiusMeters => Presence::OnSite,
            $distance - $reading->accuracyMeters > $this->radiusMeters => Presence::OffSite,
            default => Presence::Uncertain,
        };
    }
}
