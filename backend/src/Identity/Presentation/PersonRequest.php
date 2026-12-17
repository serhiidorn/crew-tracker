<?php

declare(strict_types=1);

namespace App\Identity\Presentation;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class PersonRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Вкажіть ім’я', normalizer: 'trim')]
        #[Assert\Length(max: 120, maxMessage: 'Не більше {{ limit }} символів')]
        public string $name,
        #[Assert\Choice(choices: ['worker', 'foreman', 'owner'])]
        public string $role,
        #[Assert\Uuid]
        public ?string $crewId = null,
        public bool $active = true,
        #[Assert\Regex('/^[a-zA-Z0-9._@-]{3,60}$/', message: 'Від 3 символів: латиниця, цифри, крапка, дефіс')]
        public ?string $login = null,
        #[Assert\Length(min: 10, max: 200, minMessage: 'Щонайменше {{ limit }} символів')]
        #[\SensitiveParameter]
        public ?string $password = null,
    ) {
    }
}
