<?php

declare(strict_types=1);

namespace App\Payroll\Contract;

use App\Shared\Domain\IntegrationEvent;

final readonly class MoneyIssued implements IntegrationEvent
{
    public function __construct(public string $entryId, public string $personId, public string $kind, public int $amountKopecks)
    {
    }
}
