<?php

declare(strict_types=1);

namespace App\Payroll\Presentation;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class RateRequest
{
    public function __construct(
        #[Assert\Range(notInRangeMessage: 'Ставка від 1 до 10 000 грн', min: 100, max: 1_000_000)]
        public int $hourly,
        #[Assert\Date]
        public string $effectiveFrom,
    ) {
    }
}
