<?php

declare(strict_types=1);

namespace App\Payroll\Domain;

use App\Shared\Domain\Money;
use App\Shared\Domain\RuleViolation;

/** Money handed out: an advance or a payout. Entries are never edited or deleted, mistakes are reversed. */
final readonly class LedgerEntry
{
    public function __construct(
        public string $id,
        public string $personId,
        public EntryKind $kind,
        public Money $amount,
        public string $date,
        public string $comment,
        public ?string $reversalOf = null,
    ) {
        if (null === $reversalOf && $amount->kopecks <= 0) {
            throw new RuleViolation('bad_amount', 'Сума має бути більшою за нуль');
        }
    }

    public function reverse(string $id, string $date, string $reason): self
    {
        if (null !== $this->reversalOf) {
            throw new RuleViolation('already_reversal', 'Це вже скасування, його не можна скасувати');
        }
        if ('' === trim($reason)) {
            throw new RuleViolation('reason_required', 'Вкажіть причину');
        }

        return new self($id, $this->personId, $this->kind, Money::zero()->minus($this->amount), $date, trim($reason), $this->id);
    }
}
