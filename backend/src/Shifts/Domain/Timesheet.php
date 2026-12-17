<?php

declare(strict_types=1);

namespace App\Shifts\Domain;

use App\Shared\Domain\Month;
use App\Shared\Domain\RuleViolation;

/** One person's timesheet for a month: the foreman submits it, the owner approves or returns it. */
final class Timesheet
{
    public function __construct(
        public readonly string $personId,
        public readonly Month $month,
        private TimesheetStatus $status = TimesheetStatus::Open,
        private ?string $note = null,
    ) {
    }

    public function submit(\DateTimeImmutable $now, bool $hasOpenShift): void
    {
        if (TimesheetStatus::Open !== $this->status) {
            throw new RuleViolation('timesheet_not_open', 'Табель уже подано або затверджено');
        }
        if (!$this->month->isOver($now)) {
            throw new RuleViolation('month_not_over', 'Місяць ще не закінчився');
        }
        if ($hasOpenShift) {
            throw new RuleViolation('open_shift_in_month', 'У табелі є незавершена зміна');
        }
        $this->status = TimesheetStatus::Submitted;
        $this->note = null;
    }

    public function approve(): void
    {
        if (TimesheetStatus::Submitted !== $this->status) {
            throw new RuleViolation('timesheet_not_submitted', 'Затвердити можна лише поданий табель');
        }
        $this->status = TimesheetStatus::Approved;
    }

    /** Return a submitted timesheet or explicitly open an approved one. A reason is required. */
    public function reopen(string $reason): void
    {
        if (TimesheetStatus::Open === $this->status) {
            throw new RuleViolation('timesheet_already_open', 'Табель і так відкритий для виправлень');
        }
        if ('' === trim($reason)) {
            throw new RuleViolation('reason_required', 'Вкажіть причину');
        }
        $this->status = TimesheetStatus::Open;
        $this->note = trim($reason);
    }

    /** A worker's mark may have waited for a connection, so a submitted timesheet still accepts it, an approved one does not. */
    public function assertAcceptsMarks(): void
    {
        if (TimesheetStatus::Approved === $this->status) {
            throw new RuleViolation('month_closed', 'Місяць уже затверджено, зверніться до виконроба');
        }
    }

    public function assertEditable(): void
    {
        if (TimesheetStatus::Open !== $this->status) {
            throw new RuleViolation('month_closed', 'Спочатку поверніть табель на виправлення');
        }
    }

    public function status(): TimesheetStatus
    {
        return $this->status;
    }

    public function note(): ?string
    {
        return $this->note;
    }
}
