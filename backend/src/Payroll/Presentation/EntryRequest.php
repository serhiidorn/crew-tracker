<?php

declare(strict_types=1);

namespace App\Payroll\Presentation;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class EntryRequest
{
    public function __construct(
        #[Assert\Uuid]
        public string $personId,
        #[Assert\Choice(choices: ['advance', 'payout'])]
        public string $kind,
        #[Assert\Range(notInRangeMessage: 'Сума від 1 до 1 000 000 грн', min: 100, max: 100_000_000)]
        public int $amount,
        #[Assert\Date]
        public string $date,
        #[Assert\Length(max: 300, maxMessage: 'Не більше {{ limit }} символів')]
        public string $comment = '',
    ) {
    }
}
