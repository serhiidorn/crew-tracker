<?php

declare(strict_types=1);

namespace App\Payroll\Application;

/** A person's money for a month, all amounts in kopecks. */
final readonly class Statement
{
    /** @param list<array{id: string, kind: string, amount: int, date: string, comment: string, reversed: bool, reversalOf: ?string}> $entries */
    public function __construct(
        public ?int $hourly,
        public ?string $hourlySince,
        public int $minutes,
        public int $opening,
        public int $accrued,
        public int $advances,
        public int $payouts,
        public int $closing,
        public array $entries,
    ) {
    }
}
