<?php

declare(strict_types=1);

namespace App\Absences\Infrastructure;

use App\Absences\Application\AbsenceRepository;
use App\Absences\Contract\AbsenceCalendar;
use App\Absences\Domain\AbsenceRequest;
use App\Absences\Domain\AbsenceStatus;
use App\Shared\Infrastructure\Row;
use Doctrine\DBAL\Connection;

final readonly class DbalAbsences implements AbsenceRepository, AbsenceCalendar
{
    private const int LIST_LIMIT = 200;

    public function __construct(private Connection $connection)
    {
    }

    public function find(string $requestId): ?AbsenceRequest
    {
        $row = $this->connection->fetchAssociative('SELECT * FROM absences_request WHERE id = ? FOR UPDATE', [$requestId]);

        return false === $row ? null : self::map($row);
    }

    public function lockPerson(string $personId): void
    {
        $this->connection->executeStatement('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ['absences:'.$personId]);
    }

    public function overlaps(AbsenceRequest $request): bool
    {
        return false !== $this->connection->fetchOne(
            <<<'SQL'
                SELECT 1 FROM absences_request
                WHERE person_id = ? AND id <> ? AND status IN ('pending', 'approved') AND date_from <= ? AND date_to >= ?
                LIMIT 1
                SQL,
            [$request->personId, $request->id, $request->to, $request->from],
        );
    }

    public function save(AbsenceRequest $request): void
    {
        $this->connection->executeStatement(
            <<<'SQL'
                INSERT INTO absences_request (id, person_id, date_from, date_to, comment, status, decision_note)
                VALUES (?, ?, ?, ?, ?, ?, ?)
                ON CONFLICT (id) DO UPDATE SET status = EXCLUDED.status, decision_note = EXCLUDED.decision_note
                SQL,
            [$request->id, $request->personId, $request->from, $request->to, $request->comment, $request->status()->value, $request->decisionNote()],
        );
    }

    public function latest(?string $personId = null): array
    {
        return array_map(self::map(...), $this->connection->fetchAllAssociative(
            'SELECT * FROM absences_request WHERE CAST(:person AS uuid) IS NULL OR person_id = :person ORDER BY date_from DESC, id LIMIT '.self::LIST_LIMIT,
            ['person' => $personId],
        ));
    }

    public function absentOn(string $date): array
    {
        /** @var list<string> $ids */
        $ids = $this->connection->fetchFirstColumn(
            "SELECT DISTINCT person_id FROM absences_request WHERE status = 'approved' AND ? BETWEEN date_from AND date_to",
            [$date],
        );

        return $ids;
    }

    /** @param array<string, mixed> $values */
    private static function map(array $values): AbsenceRequest
    {
        $row = new Row($values);

        return new AbsenceRequest(
            $row->string('id'),
            $row->string('person_id'),
            $row->string('date_from'),
            $row->string('date_to'),
            $row->string('comment'),
            AbsenceStatus::from($row->string('status')),
            $row->stringOrNull('decision_note'),
        );
    }
}
