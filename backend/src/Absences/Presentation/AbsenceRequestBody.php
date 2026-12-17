<?php

declare(strict_types=1);

namespace App\Absences\Presentation;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class AbsenceRequestBody
{
    public function __construct(
        #[Assert\Date(message: 'Вкажіть дату')]
        public string $from,
        #[Assert\Date(message: 'Вкажіть дату')]
        public string $to,
        #[Assert\Length(max: 300, maxMessage: 'Не більше {{ limit }} символів')]
        public string $comment = '',
    ) {
    }
}
