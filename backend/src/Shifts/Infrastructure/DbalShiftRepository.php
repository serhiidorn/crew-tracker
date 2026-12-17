<?php

declare(strict_types=1);

namespace App\Shifts\Infrastructure;

use App\Shared\Domain\Month;
use App\Shared\Infrastructure\Row;
use App\Shifts\Application\ShiftRepository;
use App\Shifts\Domain\Coordinates;
use App\Shifts\Domain\Mark;
use App\Shifts\Domain\Presence;
use App\Shifts\Domain\Shift;
use App\Shifts\Domain\Timesheet;
use App\Shifts\Domain\TimesheetStatus;
use Doctrine\DBAL\Connection;

final readonly class DbalShiftRepository implements ShiftRepository
{
    public function __construct(private Connection $connection)
    {
    }

    public function lockPerson(string $personId): void
    {
        $this->connection->executeStatement('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ['shifts:'.$personId]);
    }

    public function find(string $shiftId): ?Shift
    {
        return $this->fetch('id = ?', [$shiftId]);
    }

    public function openShiftOf(string $personId): ?Shift
    {
        return $this->fetch('person_id = ? AND finished_at IS NULL', [$personId]);
    }

    public function overlaps(Shift $shift): bool
    {
        return false !== $this->connection->fetchOne(
            'SELECT 1 FROM shifts_shift WHERE person_id = ? AND id <> ? AND tsrange(started_at, finished_at) && tsrange(?, ?) LIMIT 1',
            [
                $shift->personId,
                $shift->id,
                Row::sqlTime($shift->start()->at),
                null === $shift->finishMark() ? null : Row::sqlTime($shift->finishMark()->at),
            ],
        );
    }

    public function save(Shift $shift): void
    {
        $finish = $shift->finishMark();
        $this->connection->executeStatement(
            <<<'SQL'
                INSERT INTO shifts_shift (id, person_id, site_id, started_at, finished_at, start_mark, finish_mark, correction_reason)
                VALUES (:id, :person, :site, :started, :finished, :start, :finish, :reason)
                ON CONFLICT (id) DO UPDATE SET
                    started_at = EXCLUDED.started_at, finished_at = EXCLUDED.finished_at, start_mark = EXCLUDED.start_mark,
                    finish_mark = EXCLUDED.finish_mark, correction_reason = EXCLUDED.correction_reason
                SQL,
            [
                'id' => $shift->id,
                'person' => $shift->personId,
                'site' => $shift->siteId,
                'started' => Row::sqlTime($shift->start()->at),
                'finished' => null === $finish ? null : Row::sqlTime($finish->at),
                'start' => self::encode($shift->start()),
                'finish' => null === $finish ? null : self::encode($finish),
                'reason' => $shift->correctionReason(),
            ],
        );
    }

    public function hasOpenShiftIn(string $personId, Month $month): bool
    {
        return false !== $this->connection->fetchOne(
            'SELECT 1 FROM shifts_shift WHERE person_id = ? AND finished_at IS NULL AND started_at >= ? AND started_at < ?',
            [$personId, Row::sqlTime($month->start()), Row::sqlTime($month->end())],
        );
    }

    public function timesheet(string $personId, Month $month): Timesheet
    {
        $row = $this->connection->fetchAssociative(
            'SELECT status, note FROM shifts_timesheet WHERE person_id = ? AND month = ?',
            [$personId, (string) $month],
        );
        if (false === $row) {
            return new Timesheet($personId, $month);
        }
        $row = new Row($row);

        return new Timesheet($personId, $month, TimesheetStatus::from($row->string('status')), $row->stringOrNull('note'));
    }

    public function saveTimesheet(Timesheet $timesheet): void
    {
        $this->connection->executeStatement(
            <<<'SQL'
                INSERT INTO shifts_timesheet (person_id, month, status, note) VALUES (?, ?, ?, ?)
                ON CONFLICT (person_id, month) DO UPDATE SET status = EXCLUDED.status, note = EXCLUDED.note
                SQL,
            [$timesheet->personId, (string) $timesheet->month, $timesheet->status()->value, $timesheet->note()],
        );
    }

    /** @param list<string> $params */
    private function fetch(string $where, array $params): ?Shift
    {
        $row = $this->connection->fetchAssociative("SELECT * FROM shifts_shift WHERE $where", $params);
        if (false === $row) {
            return null;
        }
        $row = new Row($row);
        $finishedAt = $row->timeOrNull('finished_at');

        return new Shift(
            $row->string('id'),
            $row->string('person_id'),
            $row->string('site_id'),
            self::decode($row->time('started_at'), $row->string('start_mark')),
            null === $finishedAt ? null : self::decode($finishedAt, $row->string('finish_mark')),
            $row->stringOrNull('correction_reason'),
        );
    }

    private static function encode(Mark $mark): string
    {
        return json_encode([
            'presence' => $mark->presence->value,
            'received_at' => Row::sqlTime($mark->receivedAt),
            'device_time' => null === $mark->deviceTime ? null : Row::sqlTime($mark->deviceTime),
            'latitude' => $mark->point?->latitude,
            'longitude' => $mark->point?->longitude,
            'accuracy' => $mark->accuracyMeters,
            'distance' => $mark->distanceMeters,
            'deferred' => $mark->deferred,
            'clock_suspect' => $mark->clockSuspect,
        ], \JSON_THROW_ON_ERROR);
    }

    private static function decode(\DateTimeImmutable $at, string $json): Mark
    {
        $mark = Row::fromJson($json);
        $latitude = $mark->floatOrNull('latitude');

        return new Mark(
            $at,
            Presence::from($mark->string('presence')),
            $mark->time('received_at'),
            $mark->timeOrNull('device_time'),
            null === $latitude ? null : new Coordinates($latitude, $mark->float('longitude')),
            $mark->floatOrNull('accuracy'),
            $mark->intOrNull('distance'),
            $mark->bool('deferred'),
            $mark->bool('clock_suspect'),
        );
    }
}
