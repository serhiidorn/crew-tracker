<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure;

use App\Shared\Application\EventPublisher;
use App\Shared\Domain\IntegrationEvent;
use Doctrine\DBAL\Connection;
use Symfony\Component\Messenger\MessageBusInterface;

/** Puts the event into a queue stored in the same database. Outside a transaction it would lose its tie to the change. */
final readonly class OutboxEventPublisher implements EventPublisher
{
    public function __construct(private MessageBusInterface $bus, private Connection $connection)
    {
    }

    public function publish(IntegrationEvent $event): void
    {
        if (!$this->connection->isTransactionActive()) {
            throw new \LogicException('Events must be published inside a transaction');
        }
        $this->bus->dispatch($event);
    }
}
