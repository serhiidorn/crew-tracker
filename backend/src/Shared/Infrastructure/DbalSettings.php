<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure;

use App\Shared\Application\Settings;
use Doctrine\DBAL\Connection;

final readonly class DbalSettings implements Settings
{
    public function __construct(private Connection $connection)
    {
    }

    public function get(string $name): ?string
    {
        $value = $this->connection->fetchOne('SELECT value FROM app_setting WHERE name = ?', [$name]);

        return \is_string($value) ? $value : null;
    }

    public function set(string $name, ?string $value): void
    {
        if (null === $value) {
            $this->connection->delete('app_setting', ['name' => $name]);

            return;
        }
        $this->connection->executeStatement(
            'INSERT INTO app_setting (name, value) VALUES (?, ?) ON CONFLICT (name) DO UPDATE SET value = EXCLUDED.value',
            [$name, $value],
        );
    }
}
