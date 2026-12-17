<?php

declare(strict_types=1);

namespace App\Payroll\Domain;

use App\Shared\Domain\Money;
use App\Shared\Domain\RuleViolation;

/** Hourly rate, valid from the given date inclusive until the next rate. */
final readonly class Rate
{
    public function __construct(public string $effectiveFrom, public Money $hourly)
    {
        if ($hourly->kopecks <= 0) {
            throw new RuleViolation('bad_rate', 'Ставка має бути більшою за нуль');
        }
    }
}
