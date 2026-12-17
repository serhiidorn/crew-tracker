<?php

declare(strict_types=1);

namespace App\Sites\Presentation;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class SiteRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Вкажіть назву', normalizer: 'trim')]
        #[Assert\Length(max: 120, maxMessage: 'Не більше {{ limit }} символів')]
        public string $name,
        #[Assert\Length(max: 200, maxMessage: 'Не більше {{ limit }} символів')]
        public string $address,
        #[Assert\Range(min: -90, max: 90)]
        public float $latitude,
        #[Assert\Range(min: -180, max: 180)]
        public float $longitude,
        #[Assert\Range(notInRangeMessage: 'Від {{ min }} до {{ max }} метрів', min: 30, max: 2000)]
        public int $radiusMeters,
        public bool $active = true,
    ) {
    }
}
