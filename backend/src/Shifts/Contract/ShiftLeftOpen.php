<?php

declare(strict_types=1);

namespace App\Shifts\Contract;

use App\Shared\Domain\IntegrationEvent;

final readonly class ShiftLeftOpen implements IntegrationEvent
{
    public function __construct(public string $shiftId, public string $personId, public \DateTimeImmutable $startedAt)
    {
    }
}
