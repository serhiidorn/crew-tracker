<?php

declare(strict_types=1);

namespace App\Payroll\Application;

final readonly class PayrollRow
{
    public function __construct(public string $personId, public string $name, public ?string $crewName, public Statement $statement)
    {
    }
}
