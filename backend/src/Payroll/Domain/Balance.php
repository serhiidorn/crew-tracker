<?php

declare(strict_types=1);

namespace App\Payroll\Domain;

use App\Shared\Domain\Money;

/** Closing = opening + accrued - advances - payouts. A negative balance is the person's debt and is never hidden. */
final readonly class Balance
{
    public function __construct(
        public Money $opening,
        public Money $accrued,
        public Money $advances,
        public Money $payouts,
    ) {
    }

    public function closing(): Money
    {
        return $this->opening->plus($this->accrued)->minus($this->advances)->minus($this->payouts);
    }
}
