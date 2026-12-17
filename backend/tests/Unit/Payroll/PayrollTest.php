<?php

declare(strict_types=1);

namespace App\Tests\Unit\Payroll;

use App\Payroll\Domain\Balance;
use App\Payroll\Domain\EntryKind;
use App\Payroll\Domain\LedgerEntry;
use App\Payroll\Domain\Rate;
use App\Payroll\Domain\RateHistory;
use App\Shared\Domain\Money;
use App\Shared\Domain\RuleViolation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PayrollTest extends TestCase
{
    public function testNewRateDoesNotTouchOldShifts(): void
    {
        $rates = new RateHistory([
            new Rate('2026-11-15', new Money(25_000)),
            new Rate('2026-01-01', new Money(20_000)),
        ]);

        self::assertSame(160_000, $rates->payFor('2026-11-14', 480)->kopecks);
        self::assertSame(200_000, $rates->payFor('2026-11-15', 480)->kopecks);
        self::assertSame(0, $rates->payFor('2025-12-31', 480)->kopecks);
    }

    #[DataProvider('rounding')]
    public function testRoundsHalfUpToKopeck(int $hourly, int $minutes, int $expected): void
    {
        self::assertSame($expected, new Money($hourly)->forMinutes($minutes)->kopecks);
    }

    /** @return iterable<string, array{int, int, int}> */
    public static function rounding(): iterable
    {
        yield 'exact' => [18_000, 90, 27_000];
        yield 'below half goes down' => [10_010, 2, 334];
        yield 'half goes up' => [10_010, 3, 501];
        yield 'zero minutes' => [10_010, 0, 0];
    }

    public function testNegativeBalanceIsShownHonestly(): void
    {
        $balance = new Balance(new Money(-1_000), new Money(50_000), new Money(60_000), new Money(5_000));

        self::assertSame(-16_000, $balance->closing()->kopecks);
    }

    public function testReversalCancelsEntryExactlyOnce(): void
    {
        $entry = new LedgerEntry('1', 'p', EntryKind::Advance, new Money(30_000), '2026-11-10', '');
        $reversal = $entry->reverse('2', '2026-11-11', 'помилка');

        self::assertSame(0, $entry->amount->plus($reversal->amount)->kopecks);
        self::assertSame('1', $reversal->reversalOf);

        $this->expectException(RuleViolation::class);
        $reversal->reverse('3', '2026-11-12', 'ще раз');
    }

    public function testRejectsZeroAdvance(): void
    {
        $this->expectException(RuleViolation::class);

        new LedgerEntry('1', 'p', EntryKind::Advance, Money::zero(), '2026-11-10', '');
    }
}
