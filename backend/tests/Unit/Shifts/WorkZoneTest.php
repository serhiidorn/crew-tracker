<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shifts;

use App\Shared\Domain\RuleViolation;
use App\Shifts\Domain\Coordinates;
use App\Shifts\Domain\GpsReading;
use App\Shifts\Domain\Presence;
use App\Shifts\Domain\WorkZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WorkZoneTest extends TestCase
{
    /** Degrees of latitude per metre for an Earth radius of 6371 km. */
    private const float DEGREES_PER_METER = 1 / 111_194.93;

    #[DataProvider('readings')]
    public function testDecidesPresenceWithGpsErrorInMind(float $metersAway, ?float $accuracy, Presence $expected): void
    {
        $center = new Coordinates(50.0, 30.0);
        $zone = new WorkZone($center, 100);
        $point = new Coordinates(50.0 + $metersAway * self::DEGREES_PER_METER, 30.0);

        self::assertSame($expected, $zone->locate(new GpsReading($point, $accuracy)));
    }

    /** @return iterable<string, array{float, ?float, Presence}> */
    public static function readings(): iterable
    {
        yield 'at the centre, precise GPS' => [0, 10, Presence::OnSite];
        yield 'inside including the error' => [80, 15, Presence::OnSite];
        yield 'inside, but the error crosses the border' => [95, 20, Presence::Uncertain];
        yield 'outside, but could be inside' => [110, 20, Presence::Uncertain];
        yield 'far away, but very poor GPS' => [400, 1000, Presence::Uncertain];
        yield 'outside including the error' => [300, 20, Presence::OffSite];
        yield 'phone reported no accuracy' => [0, null, Presence::Uncertain];
    }

    public function testMeasuresKnownDistance(): void
    {
        $kyiv = new Coordinates(50.4501, 30.5234);
        $lviv = new Coordinates(49.8397, 24.0297);

        self::assertEqualsWithDelta(467_530, $kyiv->distanceTo($lviv), 10);
        self::assertSame(0.0, $kyiv->distanceTo($kyiv));
    }

    public function testMeasuresAcrossDateLine(): void
    {
        self::assertEqualsWithDelta(222, new Coordinates(0, 179.999)->distanceTo(new Coordinates(0, -179.999)), 1);
    }

    public function testRejectsImpossibleCoordinates(): void
    {
        $this->expectException(RuleViolation::class);

        new Coordinates(91, 0);
    }
}
