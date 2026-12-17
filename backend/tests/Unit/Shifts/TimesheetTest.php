<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shifts;

use App\Shared\Domain\Month;
use App\Shared\Domain\RuleViolation;
use App\Shifts\Domain\Timesheet;
use App\Shifts\Domain\TimesheetStatus;
use PHPUnit\Framework\TestCase;

final class TimesheetTest extends TestCase
{
    public function testApprovedMonthIsClosedUntilReopenedWithReason(): void
    {
        $sheet = self::approved();

        self::assertReason('month_closed', $sheet->assertEditable(...));
        self::assertReason('month_closed', $sheet->assertAcceptsMarks(...));
        self::assertReason('reason_required', static fn () => $sheet->reopen(' '));

        $sheet->reopen('помилка в годинах');
        $sheet->assertEditable();

        self::assertSame(TimesheetStatus::Open, $sheet->status());
        self::assertSame('помилка в годинах', $sheet->note());
    }

    public function testSubmittedMonthStillAcceptsLateMarksButNotManualEdits(): void
    {
        $sheet = self::sheet();
        $sheet->submit(self::december(), false);

        $sheet->assertAcceptsMarks();
        self::assertReason('month_closed', $sheet->assertEditable(...));
    }

    public function testCannotSubmitUnfinishedMonthOrOpenShift(): void
    {
        $lastMinute = new \DateTimeImmutable('2026-11-30 23:59 Europe/Kyiv');

        self::assertReason('month_not_over', static fn () => self::sheet()->submit($lastMinute, false));
        self::assertReason('open_shift_in_month', static fn () => self::sheet()->submit(self::december(), true));
    }

    public function testOnlySubmittedCanBeApproved(): void
    {
        self::assertReason('timesheet_not_submitted', self::sheet()->approve(...));
        self::assertReason('timesheet_not_submitted', self::approved()->approve(...));
        self::assertReason('timesheet_already_open', static fn () => self::sheet()->reopen('x'));
    }

    private static function sheet(): Timesheet
    {
        return new Timesheet('person', Month::fromString('2026-11'));
    }

    private static function approved(): Timesheet
    {
        $sheet = self::sheet();
        $sheet->submit(self::december(), false);
        $sheet->approve();

        return $sheet;
    }

    private static function december(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-12-01 00:00 Europe/Kyiv');
    }

    /** @param \Closure(): void $action */
    private static function assertReason(string $reason, \Closure $action): void
    {
        try {
            $action();
        } catch (RuleViolation $e) {
            self::assertSame($reason, $e->reason);

            return;
        }
        self::fail("Expected a $reason rejection");
    }
}
