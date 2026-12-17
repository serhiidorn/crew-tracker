<?php

declare(strict_types=1);

namespace App\Absences\Presentation;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class DecisionBody
{
    public function __construct(
        public bool $approve,
        #[Assert\Length(max: 300, maxMessage: 'Не більше {{ limit }} символів')]
        public string $reason = '',
    ) {
    }
}
