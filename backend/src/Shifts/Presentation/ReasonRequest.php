<?php

declare(strict_types=1);

namespace App\Shifts\Presentation;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ReasonRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Вкажіть причину', normalizer: 'trim')]
        #[Assert\Length(max: 300, maxMessage: 'Не більше {{ limit }} символів')]
        public string $reason,
    ) {
    }
}
