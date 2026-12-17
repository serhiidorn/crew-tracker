<?php

declare(strict_types=1);

namespace App\Shifts\Contract;

use App\Shared\Domain\IntegrationEvent;

/** The foreman entered or corrected a shift. */
final readonly class ShiftsChanged implements IntegrationEvent
{
    public function __construct(public string $personId)
    {
    }
}
