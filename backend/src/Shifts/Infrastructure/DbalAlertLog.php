<?php

declare(strict_types=1);

namespace App\Shifts\Infrastructure;

use App\Shared\Infrastructure\Row;
use App\Shifts\Application\AlertLog;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;

final readonly class DbalAlertLog implements AlertLog
{
    public function __construct(private Connection $connection, private ClockInterface $clock)
    {
    }

    public function raiseOnce(string $kind, string $subject): bool
    {
        return 1 === $this->connection->executeStatement(
            'INSERT INTO shifts_alert (kind, subject, raised_at) VALUES (?, ?, ?) ON CONFLICT DO NOTHING',
            [$kind, $subject, Row::sqlTime($this->clock->now())],
        );
    }
}
