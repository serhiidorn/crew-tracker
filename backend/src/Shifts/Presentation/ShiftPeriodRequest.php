<?php

declare(strict_types=1);

namespace App\Shifts\Presentation;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ShiftPeriodRequest
{
    public function __construct(
        public \DateTimeImmutable $startedAt,
        public \DateTimeImmutable $finishedAt,
        #[Assert\NotBlank(message: 'Вкажіть причину', normalizer: 'trim')]
        #[Assert\Length(max: 300, maxMessage: 'Не більше {{ limit }} символів')]
        public string $reason,
        #[Assert\Uuid]
        public ?string $personId = null,
        #[Assert\Uuid]
        public ?string $siteId = null,
    ) {
    }
}
