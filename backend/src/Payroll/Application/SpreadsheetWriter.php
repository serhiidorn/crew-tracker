<?php

declare(strict_types=1);

namespace App\Payroll\Application;

use App\Shared\Domain\Month;

interface SpreadsheetWriter
{
    /**
     * @param list<PayrollRow> $rows
     *
     * @return string path to a temporary XLSX file
     */
    public function write(Month $month, array $rows): string;
}
