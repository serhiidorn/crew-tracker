<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared;

use App\Shared\Domain\Month;
use App\Shared\Domain\RuleViolation;
use PHPUnit\Framework\TestCase;

final class MonthTest extends TestCase
{
    public function testBoundsFollowKyivAndClockChange(): void
    {
        $october = Month::fromString('2026-10');

        self::assertSame('2026-09-30T21:00:00+00:00', $october->start()->format('c'));
        self::assertSame('2026-10-31T22:00:00+00:00', $october->end()->format('c'));
    }

    public function testDecemberEndsInJanuary(): void
    {
        self::assertSame('2027-01', (string) Month::of(Month::fromString('2026-12')->end()));
    }

    public function testRejectsGarbage(): void
    {
        $this->expectException(RuleViolation::class);

        Month::fromString('2026-13');
    }
}
