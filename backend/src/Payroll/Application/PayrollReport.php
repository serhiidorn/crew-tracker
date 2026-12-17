<?php

declare(strict_types=1);

namespace App\Payroll\Application;

use App\Identity\Contract\PersonDirectory;
use App\Shared\Domain\Month;

final readonly class PayrollReport
{
    public function __construct(private StatementBuilder $statements, private PersonDirectory $people)
    {
    }

    /** @return list<PayrollRow> workers, plus anyone who has ever worked a shift */
    public function month(Month $month): array
    {
        $statements = $this->statements->forEveryone($month);
        $rows = [];
        foreach ($this->people->all() as $person) {
            if (!isset($statements[$person->id]) && (!$person->isWorker() || !$person->active)) {
                continue;
            }
            $rows[] = new PayrollRow(
                $person->id,
                $person->name,
                $person->crewName,
                $statements[$person->id] ?? $this->statements->forPerson($person->id, $month),
            );
        }

        return $rows;
    }
}
