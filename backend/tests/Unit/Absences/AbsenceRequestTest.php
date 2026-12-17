<?php

declare(strict_types=1);

namespace App\Tests\Unit\Absences;

use App\Absences\Domain\AbsenceRequest;
use App\Absences\Domain\AbsenceStatus;
use App\Shared\Domain\RuleViolation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AbsenceRequestTest extends TestCase
{
    #[DataProvider('badPeriods')]
    public function testRejectsBadPeriod(string $from, string $to): void
    {
        $this->expectException(RuleViolation::class);

        AbsenceRequest::file('a', 'p', $from, $to, '', '2026-12-17');
    }

    /** @return iterable<string, array{string, string}> */
    public static function badPeriods(): iterable
    {
        yield 'yesterday' => ['2026-12-16', '2026-12-18'];
        yield 'end before start' => ['2026-12-20', '2026-12-19'];
        yield '32 days' => ['2026-12-17', '2027-01-17'];
    }

    public function testIsDecidedOnlyOnce(): void
    {
        $request = AbsenceRequest::file('a', 'p', '2026-12-17', '2026-12-17', '', '2026-12-17');
        $request->approve();
        self::assertSame(AbsenceStatus::Approved, $request->status());

        $this->expectException(RuleViolation::class);
        $request->reject('передумав');
    }
}
