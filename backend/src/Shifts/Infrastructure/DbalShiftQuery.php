<?php

declare(strict_types=1);

namespace App\Shifts\Infrastructure;

use App\Shared\Domain\CompanyTime;
use App\Shared\Domain\Month;
use App\Shared\Infrastructure\Row;
use App\Shifts\Application\LocationRetention;
use App\Shifts\Application\MarkView;
use App\Shifts\Application\ShiftQuery;
use App\Shifts\Application\ShiftView;
use App\Shifts\Application\TimesheetState;
use App\Shifts\Contract\WorkedShift;
use App\Shifts\Contract\WorkedTime;
use App\Sites\Contract\SiteDirectory;
use Doctrine\DBAL\Connection;

final readonly class DbalShiftQuery implements ShiftQuery, WorkedTime, LocationRetention
{
    public function __construct(private Connection $connection, private SiteDirectory $sites)
    {
    }

    public function inMonth(Month $month, ?string $personId = null): array
    {
        return $this->startedBetween($month->start(), $month->end(), $personId);
    }

    public function startedBetween(\DateTimeImmutable $from, \DateTimeImmutable $to, ?string $personId = null): array
    {
        return $this->fetch(
            's.started_at >= :from AND s.started_at < :to AND (CAST(:person AS uuid) IS NULL OR s.person_id = :person)',
            ['from' => Row::sqlTime($from), 'to' => Row::sqlTime($to), 'person' => $personId],
        );
    }

    public function open(?string $personId = null): array
    {
        return $this->fetch('s.finished_at IS NULL AND (CAST(:person AS uuid) IS NULL OR s.person_id = :person)', ['person' => $personId]);
    }

    public function personsWithShiftOn(string $date): array
    {
        $start = new \DateTimeImmutable($date, CompanyTime::zone());

        /** @var list<string> $ids */
        $ids = $this->connection->fetchFirstColumn(
            'SELECT DISTINCT person_id FROM shifts_shift WHERE tsrange(started_at, finished_at) && tsrange(?, ?)',
            [Row::sqlTime($start), Row::sqlTime($start->modify('+1 day'))],
        );

        return $ids;
    }

    public function timesheets(Month $month): array
    {
        $states = [];
        foreach ($this->connection->fetchAllAssociative('SELECT * FROM shifts_timesheet WHERE month = ?', [(string) $month]) as $values) {
            $row = new Row($values);
            $states[$row->string('person_id')] = new TimesheetState($row->string('status'), $row->stringOrNull('note'));
        }

        return $states;
    }

    public function finishedBefore(\DateTimeImmutable $before, ?string $personId = null): array
    {
        $rows = $this->connection->fetchAllAssociative(
            <<<'SQL'
                SELECT person_id, started_at, floor(extract(epoch FROM finished_at - started_at) / 60)::int AS minutes
                FROM shifts_shift
                WHERE finished_at IS NOT NULL AND started_at < :before AND (CAST(:person AS uuid) IS NULL OR person_id = :person)
                ORDER BY started_at
                SQL,
            ['before' => Row::sqlTime($before), 'person' => $personId],
        );

        return array_map(static function (array $values): WorkedShift {
            $row = new Row($values);

            return new WorkedShift($row->string('person_id'), CompanyTime::date($row->time('started_at')), $row->int('minutes'));
        }, $rows);
    }

    public function lastApprovedMonth(string $personId): ?string
    {
        $month = $this->connection->fetchOne("SELECT max(month) FROM shifts_timesheet WHERE person_id = ? AND status = 'approved'", [$personId]);

        return \is_string($month) ? $month : null;
    }

    public function eraseBefore(\DateTimeImmutable $before): int
    {
        $erased = 0;
        foreach (['start_mark', 'finish_mark'] as $column) {
            $erased += (int) $this->connection->executeStatement(
                <<<SQL
                    UPDATE shifts_shift SET $column = $column || '{"latitude": null, "longitude": null, "accuracy": null}'
                    WHERE started_at < ? AND $column ->> 'latitude' IS NOT NULL
                    SQL,
                [Row::sqlTime($before)],
            );
        }

        return $erased;
    }

    /**
     * @param array<string, ?string> $params
     *
     * @return list<ShiftView>
     */
    private function fetch(string $where, array $params): array
    {
        $rows = $this->connection->fetchAllAssociative(
            <<<SQL
                SELECT s.*, (SELECT string_agg(p.id::text, ',' ORDER BY p.taken_at) FROM shifts_photo p WHERE p.shift_id = s.id) AS photos
                FROM shifts_shift s
                WHERE $where
                ORDER BY s.started_at
                SQL,
            $params,
        );
        $sites = [] === $rows ? [] : $this->sites->all();

        return array_map(static function (array $values) use ($sites): ShiftView {
            $row = new Row($values);
            $startedAt = $row->time('started_at');
            $finishedAt = $row->timeOrNull('finished_at');
            $siteId = $row->string('site_id');
            $photos = $row->stringOrNull('photos');

            return new ShiftView(
                $row->string('id'),
                $row->string('person_id'),
                $siteId,
                $sites[$siteId]->name ?? '',
                CompanyTime::date($startedAt),
                $startedAt->format('c'),
                $finishedAt?->format('c'),
                null === $finishedAt ? null : intdiv($finishedAt->getTimestamp() - $startedAt->getTimestamp(), 60),
                self::mark($row->string('start_mark')),
                null === $finishedAt ? null : self::mark($row->string('finish_mark')),
                $row->stringOrNull('correction_reason'),
                null === $photos ? [] : explode(',', $photos),
            );
        }, $rows);
    }

    private static function mark(string $json): MarkView
    {
        $mark = Row::fromJson($json);
        $accuracy = $mark->floatOrNull('accuracy');

        return new MarkView(
            $mark->string('presence'),
            $mark->intOrNull('distance'),
            null === $accuracy ? null : (int) ceil($accuracy),
            $mark->bool('deferred'),
            $mark->bool('clock_suspect'),
            $mark->timeOrNull('device_time')?->format('c'),
            $mark->time('received_at')->format('c'),
            $mark->floatOrNull('latitude'),
            $mark->floatOrNull('longitude'),
        );
    }
}
