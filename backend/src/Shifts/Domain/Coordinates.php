<?php

declare(strict_types=1);

namespace App\Shifts\Domain;

use App\Shared\Domain\RuleViolation;

final readonly class Coordinates
{
    private const int EARTH_RADIUS_METERS = 6_371_000;

    public function __construct(public float $latitude, public float $longitude)
    {
        if (!is_finite($latitude) || !is_finite($longitude) || abs($latitude) > 90 || abs($longitude) > 180) {
            throw new RuleViolation('bad_coordinates', 'Некоректні координати');
        }
    }

    public function distanceTo(self $other): float
    {
        $latitude = deg2rad($other->latitude - $this->latitude);
        $longitude = deg2rad($other->longitude - $this->longitude);
        $a = sin($latitude / 2) ** 2
            + cos(deg2rad($this->latitude)) * cos(deg2rad($other->latitude)) * sin($longitude / 2) ** 2;

        return 2 * self::EARTH_RADIUS_METERS * asin(min(1.0, sqrt($a)));
    }
}
