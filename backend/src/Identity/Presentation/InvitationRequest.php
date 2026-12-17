<?php

declare(strict_types=1);

namespace App\Identity\Presentation;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class InvitationRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Введіть код', normalizer: 'trim')]
        #[Assert\Length(max: 64)]
        public string $code,
    ) {
    }
}
