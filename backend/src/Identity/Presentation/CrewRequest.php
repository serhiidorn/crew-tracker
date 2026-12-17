<?php

declare(strict_types=1);

namespace App\Identity\Presentation;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CrewRequest
{
    /** @param list<int> $workDays */
    public function __construct(
        #[Assert\NotBlank(message: 'Вкажіть назву', normalizer: 'trim')]
        #[Assert\Length(max: 120, maxMessage: 'Не більше {{ limit }} символів')]
        public string $name,
        #[Assert\Regex('/^([01]\d|2[0-3]):[0-5]\d$/', message: 'Час у вигляді 08:00')]
        public string $workStart,
        #[Assert\All([new Assert\Range(min: 1, max: 7)])]
        #[Assert\Unique]
        public array $workDays,
    ) {
    }
}
