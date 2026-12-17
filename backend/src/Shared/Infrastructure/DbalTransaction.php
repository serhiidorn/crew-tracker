<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure;

use App\Shared\Application\Transaction;
use Doctrine\DBAL\Connection;

final readonly class DbalTransaction implements Transaction
{
    public function __construct(private Connection $connection)
    {
    }

    public function run(\Closure $work): mixed
    {
        return $this->connection->transactional(static fn (): mixed => $work());
    }
}
