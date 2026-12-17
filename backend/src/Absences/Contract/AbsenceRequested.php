<?php

declare(strict_types=1);

namespace App\Absences\Contract;

use App\Shared\Domain\IntegrationEvent;

final readonly class AbsenceRequested implements IntegrationEvent
{
    public function __construct(public string $requestId, public string $personId, public string $from, public string $to)
    {
    }
}
