<?php

declare(strict_types=1);

namespace App\Shifts\Domain;

use App\Shared\Domain\CompanyTime;

/**
 * Three times of one mark: tapped and sent by the phone clock, received by the server clock.
 * The gap between sent and received shows how wrong the phone clock is.
 */
final readonly class MarkTiming
{
    private const int DEFERRED_AFTER_SECONDS = 60;
    private const int CLOCK_TOLERANCE_SECONDS = 300;

    public \DateTimeImmutable $markedAt;
    public \DateTimeImmutable $sentAt;
    public \DateTimeImmutable $receivedAt;

    public function __construct(\DateTimeImmutable $markedAt, \DateTimeImmutable $sentAt, \DateTimeImmutable $receivedAt)
    {
        $this->markedAt = self::normalize($markedAt);
        $this->sentAt = self::normalize($sentAt);
        $this->receivedAt = self::normalize($receivedAt);
    }

    /** The mark waited in the phone because there was no connection. */
    public function isDeferred(): bool
    {
        return $this->sentAt->getTimestamp() - $this->markedAt->getTimestamp() > self::DEFERRED_AFTER_SECONDS;
    }

    public function isClockSuspect(): bool
    {
        return $this->markedAt > $this->sentAt
            || abs($this->receivedAt->getTimestamp() - $this->sentAt->getTimestamp()) > self::CLOCK_TOLERANCE_SECONDS;
    }

    /** Online the server clock wins. Offline the tap time is used, but never later than receipt. */
    public function effectiveTime(): \DateTimeImmutable
    {
        return $this->isDeferred() ? min($this->markedAt, $this->receivedAt) : $this->receivedAt;
    }

    private static function normalize(\DateTimeImmutable $time): \DateTimeImmutable
    {
        return CompanyTime::utc($time)->setMicrosecond(0);
    }
}
