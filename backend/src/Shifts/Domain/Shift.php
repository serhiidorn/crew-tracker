<?php

declare(strict_types=1);

namespace App\Shifts\Domain;

use App\Shared\Domain\Month;
use App\Shared\Domain\RuleViolation;

final class Shift
{
    private const int MAX_MANUAL_SECONDS = 24 * 3600;

    public function __construct(
        public readonly string $id,
        public readonly string $personId,
        public readonly string $siteId,
        private Mark $start,
        private ?Mark $finish = null,
        private ?string $correctionReason = null,
    ) {
    }

    public static function enterManually(
        string $id,
        string $personId,
        string $siteId,
        \DateTimeImmutable $startedAt,
        \DateTimeImmutable $finishedAt,
        string $reason,
        \DateTimeImmutable $now,
    ): self {
        $shift = new self($id, $personId, $siteId, Mark::manual($startedAt, $now));
        $shift->correct($startedAt, $finishedAt, $reason, $now);

        return $shift;
    }

    /** @return bool false if this repeats an already accepted mark */
    public function finish(Mark $mark): bool
    {
        if (null !== $this->finish) {
            if ($this->finish->isSameTapAs($mark)) {
                return false;
            }
            throw new RuleViolation('shift_already_finished', 'Зміну вже завершено');
        }
        if ($mark->at <= $this->start->at) {
            throw new RuleViolation('finish_before_start', 'Кінець зміни має бути пізніше за початок');
        }
        $this->finish = $mark;

        return true;
    }

    /** Correction by the foreman. An unchanged mark keeps its location. */
    public function correct(
        \DateTimeImmutable $startedAt,
        \DateTimeImmutable $finishedAt,
        string $reason,
        \DateTimeImmutable $now,
    ): void {
        $reason = trim($reason);
        if ('' === $reason) {
            throw new RuleViolation('reason_required', 'Вкажіть причину виправлення');
        }
        if ($finishedAt <= $startedAt) {
            throw new RuleViolation('finish_before_start', 'Кінець зміни має бути пізніше за початок');
        }
        if ($finishedAt > $now) {
            throw new RuleViolation('finish_in_future', 'Кінець зміни не може бути в майбутньому');
        }
        if ($finishedAt->getTimestamp() - $startedAt->getTimestamp() > self::MAX_MANUAL_SECONDS) {
            throw new RuleViolation('shift_too_long', 'Зміна не може тривати понад 24 години');
        }

        $this->start = $this->start->at == $startedAt ? $this->start : Mark::manual($startedAt, $now);
        $this->finish = $this->finish?->at == $finishedAt ? $this->finish : Mark::manual($finishedAt, $now);
        $this->correctionReason = $reason;
    }

    public function start(): Mark
    {
        return $this->start;
    }

    public function finishMark(): ?Mark
    {
        return $this->finish;
    }

    public function correctionReason(): ?string
    {
        return $this->correctionReason;
    }

    /** Whole minutes between two instants, so midnight and clock changes do not distort it. */
    public function workedMinutes(): ?int
    {
        return null === $this->finish
            ? null
            : intdiv($this->finish->at->getTimestamp() - $this->start->at->getTimestamp(), 60);
    }

    /** The whole shift belongs to the month it started in. */
    public function month(): Month
    {
        return Month::of($this->start->at);
    }
}
