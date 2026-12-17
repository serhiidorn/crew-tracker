<?php

declare(strict_types=1);

namespace App\Payroll\Domain;

use App\Shared\Domain\Money;

final readonly class RateHistory
{
    /** @var list<Rate> newest first */
    private array $rates;

    /** @param list<Rate> $rates */
    public function __construct(array $rates)
    {
        usort($rates, static fn (Rate $a, Rate $b): int => $b->effectiveFrom <=> $a->effectiveFrom);
        $this->rates = $rates;
    }

    /** Rate on the day the shift started (Y-m-d), null if there was none yet. */
    public function on(string $date): ?Rate
    {
        return array_find($this->rates, static fn (Rate $rate): bool => $rate->effectiveFrom <= $date);
    }

    /** Pay for a shift. The whole shift uses the rate of the day it started. */
    public function payFor(string $date, int $minutes): Money
    {
        return $this->on($date)?->hourly->forMinutes($minutes) ?? Money::zero();
    }
}
