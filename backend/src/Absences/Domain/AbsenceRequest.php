<?php

declare(strict_types=1);

namespace App\Absences\Domain;

use App\Shared\Domain\RuleViolation;

/** Day-off request. Kyiv dates, both inclusive, Y-m-d. */
final class AbsenceRequest
{
    private const int MAX_DAYS = 31;

    public function __construct(
        public readonly string $id,
        public readonly string $personId,
        public readonly string $from,
        public readonly string $to,
        public readonly string $comment,
        private AbsenceStatus $status = AbsenceStatus::Pending,
        private ?string $decisionNote = null,
    ) {
    }

    public static function file(string $id, string $personId, string $from, string $to, string $comment, string $today): self
    {
        if ($from < $today) {
            throw new RuleViolation('absence_in_past', 'Заявку можна подати лише на сьогодні або пізніше');
        }
        if ($to < $from) {
            throw new RuleViolation('bad_period', 'Кінець періоду раніше за початок');
        }
        $days = (int) new \DateTimeImmutable($from)->diff(new \DateTimeImmutable($to))->days + 1;
        if ($days > self::MAX_DAYS) {
            throw new RuleViolation('period_too_long', 'Одна заявка: не більше 31 дня');
        }

        return new self($id, $personId, $from, $to, trim($comment));
    }

    public function approve(): void
    {
        $this->assertPending();
        $this->status = AbsenceStatus::Approved;
    }

    public function reject(string $reason): void
    {
        $this->assertPending();
        if ('' === trim($reason)) {
            throw new RuleViolation('reason_required', 'Вкажіть причину відмови');
        }
        $this->status = AbsenceStatus::Rejected;
        $this->decisionNote = trim($reason);
    }

    public function cancel(): void
    {
        $this->assertPending();
        $this->status = AbsenceStatus::Cancelled;
    }

    public function status(): AbsenceStatus
    {
        return $this->status;
    }

    public function decisionNote(): ?string
    {
        return $this->decisionNote;
    }

    private function assertPending(): void
    {
        if (AbsenceStatus::Pending !== $this->status) {
            throw new RuleViolation('absence_already_decided', 'Заявку вже розглянуто');
        }
    }
}
