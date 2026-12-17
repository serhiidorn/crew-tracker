<?php

declare(strict_types=1);

namespace App\Notifications\Infrastructure;

use App\Notifications\Application\SentLog;
use App\Shared\Infrastructure\Row;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;

final readonly class DbalSentLog implements SentLog
{
    public function __construct(private Connection $connection, private ClockInterface $clock)
    {
    }

    public function markSent(string $eventKey, int $chatId): bool
    {
        return 1 === $this->connection->executeStatement(
            'INSERT INTO notifications_sent (event_key, chat_id, sent_at) VALUES (?, ?, ?) ON CONFLICT DO NOTHING',
            [$eventKey, $chatId, Row::sqlTime($this->clock->now())],
        );
    }
}
