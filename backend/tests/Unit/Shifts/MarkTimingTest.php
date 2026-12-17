<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shifts;

use App\Shifts\Domain\MarkTiming;
use PHPUnit\Framework\TestCase;

final class MarkTimingTest extends TestCase
{
    public function testTrustsServerWhenSentRightAway(): void
    {
        $timing = self::timing('08:00:00', '08:00:05', '08:00:07');

        self::assertFalse($timing->isDeferred());
        self::assertFalse($timing->isClockSuspect());
        self::assertSame('08:00:07', $timing->effectiveTime()->format('H:i:s'));
    }

    public function testKeepsTapTimeWhenPhoneWasOffline(): void
    {
        $timing = self::timing('08:00:00', '11:30:00', '11:30:02');

        self::assertTrue($timing->isDeferred());
        self::assertFalse($timing->isClockSuspect());
        self::assertSame('08:00:00', $timing->effectiveTime()->format('H:i:s'));
    }

    public function testFlagsWrongPhoneClock(): void
    {
        $timing = self::timing('06:00:00', '06:00:03', '08:00:00');

        self::assertTrue($timing->isClockSuspect());
        self::assertSame('08:00:00', $timing->effectiveTime()->format('H:i:s'));
    }

    public function testDeferredMarkNeverLandsInTheFuture(): void
    {
        $timing = self::timing('10:00:00', '10:30:00', '08:00:00');

        self::assertTrue($timing->isClockSuspect());
        self::assertSame('08:00:00', $timing->effectiveTime()->format('H:i:s'));
    }

    public function testFlagsMarkMadeAfterSending(): void
    {
        self::assertTrue(self::timing('08:10:00', '08:00:00', '08:00:01')->isClockSuspect());
    }

    public function testConvertsPhoneZoneToUtc(): void
    {
        $tap = new \DateTimeImmutable('2026-07-01T08:00:00+03:00');
        $timing = new MarkTiming($tap, $tap->modify('+2 hours'), $tap->modify('+2 hours'));

        self::assertSame('2026-07-01T05:00:00+00:00', $timing->effectiveTime()->format('c'));
    }

    private static function timing(string $marked, string $sent, string $received): MarkTiming
    {
        $at = static fn (string $time): \DateTimeImmutable => new \DateTimeImmutable("2026-11-10 $time UTC");

        return new MarkTiming($at($marked), $at($sent), $at($received));
    }
}
