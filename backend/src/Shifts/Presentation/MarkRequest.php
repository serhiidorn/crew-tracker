<?php

declare(strict_types=1);

namespace App\Shifts\Presentation;

use App\Shifts\Application\MarkInput;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class MarkRequest
{
    public function __construct(
        #[Assert\Range(min: -90, max: 90)]
        public float $latitude,
        #[Assert\Range(min: -180, max: 180)]
        public float $longitude,
        #[Assert\PositiveOrZero]
        public ?float $accuracy,
        public \DateTimeImmutable $markedAt,
        public \DateTimeImmutable $sentAt,
        #[Assert\Uuid]
        public ?string $siteId = null,
    ) {
    }

    public function toInput(string $personId, string $shiftId): MarkInput
    {
        return new MarkInput($personId, $shiftId, $this->latitude, $this->longitude, $this->accuracy, $this->markedAt, $this->sentAt);
    }
}
