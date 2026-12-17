<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shifts;

use App\Shared\Domain\RuleViolation;
use App\Shifts\Domain\Coordinates;
use App\Shifts\Domain\GpsReading;
use App\Shifts\Domain\Mark;
use App\Shifts\Domain\MarkTiming;
use App\Shifts\Domain\Presence;
use App\Shifts\Domain\Shift;
use App\Shifts\Domain\WorkZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ShiftTest extends TestCase
{
    #[DataProvider('periods')]
    public function testCountsRealMinutes(string $start, string $finish, int $minutes): void
    {
        $shift = self::shift($start);
        $shift->finish(self::mark($finish));

        self::assertSame($minutes, $shift->workedMinutes());
    }

    /** @return iterable<string, array{string, string, int}> */
    public static function periods(): iterable
    {
        yield 'ordinary day' => ['2026-11-10 08:00 Europe/Kyiv', '2026-11-10 17:30 Europe/Kyiv', 570];
        yield 'across midnight' => ['2026-11-10 22:00 Europe/Kyiv', '2026-11-11 06:00 Europe/Kyiv', 480];
        yield 'spring night is an hour shorter' => ['2026-03-28 22:00 Europe/Kyiv', '2026-03-29 06:00 Europe/Kyiv', 420];
        yield 'autumn night is an hour longer' => ['2026-10-24 22:00 Europe/Kyiv', '2026-10-25 06:00 Europe/Kyiv', 540];
        yield 'incomplete minute does not count' => ['2026-11-10 08:00:00 UTC', '2026-11-10 08:01:59 UTC', 1];
    }

    public function testBelongsToMonthOfStartInKyiv(): void
    {
        self::assertSame('2026-11', (string) self::shift('2026-11-30 23:30 Europe/Kyiv')->month());
        self::assertSame('2026-12', (string) self::shift('2026-11-30 22:30 UTC')->month());
    }

    public function testRepeatedFinishIsNotAnError(): void
    {
        $shift = self::shift('2026-11-10 08:00 UTC');
        $tap = new \DateTimeImmutable('2026-11-10 17:00 UTC');

        self::assertTrue($shift->finish(self::takenMark($tap, $tap)));
        self::assertFalse($shift->finish(self::takenMark($tap, $tap->modify('+40 seconds'))));
        self::assertSame('17:00', $shift->finishMark()?->at->format('H:i'));
    }

    public function testSecondDifferentFinishIsRejected(): void
    {
        $shift = self::shift('2026-11-10 08:00 UTC');
        $shift->finish(self::mark('2026-11-10 17:00 UTC'));

        $this->expectExceptionObject(new RuleViolation('shift_already_finished', 'Зміну вже завершено'));
        $shift->finish(self::mark('2026-11-10 18:00 UTC'));
    }

    public function testCannotFinishBeforeStart(): void
    {
        $this->expectException(RuleViolation::class);

        self::shift('2026-11-10 08:00 UTC')->finish(self::mark('2026-11-10 07:59 UTC'));
    }

    public function testCorrectionKeepsUntouchedMark(): void
    {
        $start = new \DateTimeImmutable('2026-11-10 08:00 UTC');
        $shift = new Shift('s', 'p', 'o', self::takenMark($start, $start));

        $shift->correct($start, new \DateTimeImmutable('2026-11-10 17:00 UTC'), ' забув закрити ', new \DateTimeImmutable('2026-11-11 09:00 UTC'));

        self::assertSame(Presence::OnSite, $shift->start()->presence);
        self::assertSame(Presence::Manual, $shift->finishMark()?->presence);
        self::assertSame('забув закрити', $shift->correctionReason());
        self::assertSame(540, $shift->workedMinutes());
    }

    #[DataProvider('badCorrections')]
    public function testRejectsBadCorrection(string $finish, string $reason, string $expected): void
    {
        $shift = self::shift('2026-11-10 08:00 UTC');

        try {
            $shift->correct($shift->start()->at, new \DateTimeImmutable($finish), $reason, new \DateTimeImmutable('2026-11-12 00:00 UTC'));
            self::fail('The correction must be rejected');
        } catch (RuleViolation $e) {
            self::assertSame($expected, $e->reason);
            self::assertNull($shift->finishMark());
        }
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function badCorrections(): iterable
    {
        yield 'no reason' => ['2026-11-10 17:00 UTC', '  ', 'reason_required'];
        yield 'end before start' => ['2026-11-10 07:00 UTC', 'x', 'finish_before_start'];
        yield 'end in the future' => ['2026-11-12 00:01 UTC', 'x', 'finish_in_future'];
        yield 'longer than a day' => ['2026-11-11 08:01 UTC', 'x', 'shift_too_long'];
    }

    private static function shift(string $start): Shift
    {
        return new Shift('shift', 'person', 'site', self::mark($start));
    }

    private static function mark(string $at): Mark
    {
        return Mark::manual(new \DateTimeImmutable($at), new \DateTimeImmutable($at));
    }

    private static function takenMark(\DateTimeImmutable $tap, \DateTimeImmutable $received): Mark
    {
        $point = new Coordinates(50, 30);

        return Mark::take(new GpsReading($point, 5), new WorkZone($point, 100), new MarkTiming($tap, $received, $received));
    }
}
