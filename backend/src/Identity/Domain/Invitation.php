<?php

declare(strict_types=1);

namespace App\Identity\Domain;

use App\Shared\Domain\RuleViolation;

/** One-time invitation. Only the hash of the code is stored. */
final class Invitation
{
    public const int LIFETIME_DAYS = 7;

    public function __construct(
        public readonly string $codeHash,
        public readonly string $personId,
        public readonly \DateTimeImmutable $expiresAt,
        private ?\DateTimeImmutable $usedAt = null,
    ) {
    }

    public static function issue(string $codeHash, string $personId, \DateTimeImmutable $now): self
    {
        return new self($codeHash, $personId, $now->modify('+'.self::LIFETIME_DAYS.' days'));
    }

    public function accept(\DateTimeImmutable $now): void
    {
        if (null !== $this->usedAt) {
            throw new RuleViolation('invitation_used', 'Запрошення вже використано');
        }
        if ($now >= $this->expiresAt) {
            throw new RuleViolation('invitation_expired', 'Термін дії запрошення минув, попросіть нове');
        }
        $this->usedAt = $now;
    }

    public function usedAt(): ?\DateTimeImmutable
    {
        return $this->usedAt;
    }
}
