<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure;

use App\Shared\Application\AuditEntry;
use App\Shared\Application\AuditLog;
use App\Shared\Application\AuditQuery;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;

final readonly class DbalAuditLog implements AuditLog, AuditQuery
{
    public function __construct(private Connection $connection, private ClockInterface $clock)
    {
    }

    public function record(string $actorId, string $action, string $summary): void
    {
        $this->connection->insert('audit_log', [
            'happened_at' => Row::sqlTime($this->clock->now()),
            'actor_id' => $actorId,
            'action' => $action,
            'summary' => $summary,
        ]);
    }

    public function latest(?int $before, int $limit): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT * FROM audit_log WHERE id < ? ORDER BY id DESC LIMIT '.$limit,
            [$before ?? \PHP_INT_MAX],
        );

        return array_map(static function (array $values): AuditEntry {
            $row = new Row($values);

            return new AuditEntry(
                $row->int('id'),
                $row->time('happened_at')->format('c'),
                $row->string('actor_id'),
                $row->string('action'),
                $row->string('summary'),
            );
        }, $rows);
    }
}
