<?php

declare(strict_types=1);

namespace App\Shifts\Contract;

use App\Shared\Domain\IntegrationEvent;

final readonly class WorkerMissing implements IntegrationEvent
{
    public function __construct(public string $personId, public string $date)
    {
    }
}
