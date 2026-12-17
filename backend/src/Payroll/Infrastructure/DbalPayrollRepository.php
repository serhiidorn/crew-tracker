<?php

declare(strict_types=1);

namespace App\Payroll\Infrastructure;

use App\Payroll\Application\PayrollRepository;
use App\Payroll\Domain\EntryKind;
use App\Payroll\Domain\LedgerEntry;
use App\Payroll\Domain\Rate;
use App\Payroll\Domain\RateHistory;
use App\Shared\Domain\Money;
use App\Shared\Infrastructure\Row;
use Doctrine\DBAL\Connection;

final readonly class DbalPayrollRepository implements PayrollRepository
{
    public function __construct(private Connection $connection)
    {
    }

    public function saveRate(string $personId, Rate $rate): void
    {
        $this->connection->executeStatement(
            <<<'SQL'
                INSERT INTO payroll_rate (person_id, effective_from, hourly_kopecks) VALUES (?, ?, ?)
                ON CONFLICT (person_id, effective_from) DO UPDATE SET hourly_kopecks = EXCLUDED.hourly_kopecks
                SQL,
            [$personId, $rate->effectiveFrom, $rate->hourly->kopecks],
        );
    }

    public function rates(string $personId): RateHistory
    {
        return new RateHistory(array_map(static function (array $values): Rate {
            $row = new Row($values);

            return new Rate($row->string('effective_from'), new Money($row->int('hourly_kopecks')));
        }, $this->connection->fetchAllAssociative('SELECT * FROM payroll_rate WHERE person_id = ?', [$personId])));
    }

    public function addEntry(LedgerEntry $entry): bool
    {
        return 1 === $this->connection->executeStatement(
            <<<'SQL'
                INSERT INTO payroll_entry (id, person_id, kind, amount_kopecks, entry_date, comment, reversal_of)
                VALUES (?, ?, ?, ?, ?, ?, ?) ON CONFLICT (id) DO NOTHING
                SQL,
            [$entry->id, $entry->personId, $entry->kind->value, $entry->amount->kopecks, $entry->date, $entry->comment, $entry->reversalOf],
        );
    }

    public function findEntry(string $entryId): ?LedgerEntry
    {
        $row = $this->connection->fetchAssociative('SELECT * FROM payroll_entry WHERE id = ?', [$entryId]);

        return false === $row ? null : self::entry($row);
    }

    public function isReversed(string $entryId): bool
    {
        return false !== $this->connection->fetchOne('SELECT 1 FROM payroll_entry WHERE reversal_of = ?', [$entryId]);
    }

    public function entries(string $personId, string $before): array
    {
        return array_map(self::entry(...), $this->connection->fetchAllAssociative(
            'SELECT * FROM payroll_entry WHERE person_id = ? AND entry_date < ? ORDER BY entry_date DESC, id',
            [$personId, $before],
        ));
    }

    /** @param array<string, mixed> $values */
    private static function entry(array $values): LedgerEntry
    {
        $row = new Row($values);

        return new LedgerEntry(
            $row->string('id'),
            $row->string('person_id'),
            EntryKind::from($row->string('kind')),
            new Money($row->int('amount_kopecks')),
            $row->string('entry_date'),
            $row->string('comment'),
            $row->stringOrNull('reversal_of'),
        );
    }
}
