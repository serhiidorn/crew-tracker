<?php

declare(strict_types=1);

namespace App\Payroll\Application;

use App\Payroll\Domain\LedgerEntry;
use App\Payroll\Domain\Rate;
use App\Payroll\Domain\RateHistory;

interface PayrollRepository
{
    public function saveRate(string $personId, Rate $rate): void;

    public function rates(string $personId): RateHistory;

    /** @return bool false if an entry with this id already exists */
    public function addEntry(LedgerEntry $entry): bool;

    public function findEntry(string $entryId): ?LedgerEntry;

    public function isReversed(string $entryId): bool;

    /**
     * @param string $before Y-m-d, exclusive
     *
     * @return list<LedgerEntry> newest first
     */
    public function entries(string $personId, string $before): array;
}
