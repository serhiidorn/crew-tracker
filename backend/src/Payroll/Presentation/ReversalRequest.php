<?php

declare(strict_types=1);

namespace App\Payroll\Presentation;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ReversalRequest
{
    public function __construct(
        #[Assert\Uuid]
        public string $id,
        #[Assert\NotBlank(message: 'Вкажіть причину', normalizer: 'trim')]
        #[Assert\Length(max: 300, maxMessage: 'Не більше {{ limit }} символів')]
        public string $reason,
    ) {
    }
}
