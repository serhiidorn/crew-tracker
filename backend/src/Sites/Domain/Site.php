<?php

declare(strict_types=1);

namespace App\Sites\Domain;

use App\Shared\Domain\RuleViolation;

/** A site: a point on the map and the radius within which a mark counts as on site. */
final readonly class Site
{
    public const int MIN_RADIUS = 30;
    public const int MAX_RADIUS = 2000;

    public function __construct(
        public string $id,
        public string $name,
        public string $address,
        public float $latitude,
        public float $longitude,
        public int $radiusMeters,
        public bool $active,
    ) {
        if ('' === trim($name)) {
            throw new RuleViolation('name_required', 'Вкажіть назву об’єкта');
        }
        if (abs($latitude) > 90 || abs($longitude) > 180) {
            throw new RuleViolation('bad_coordinates', 'Некоректні координати');
        }
        if ($radiusMeters < self::MIN_RADIUS || $radiusMeters > self::MAX_RADIUS) {
            throw new RuleViolation('bad_radius', 'Радіус: від 30 до 2000 метрів');
        }
    }
}
