<?php

declare(strict_types=1);

namespace App\Sites\Infrastructure;

use App\Shared\Domain\NotFound;
use App\Shared\Infrastructure\Row;
use App\Sites\Application\SiteRepository;
use App\Sites\Contract\SiteDirectory;
use App\Sites\Contract\SiteInfo;
use App\Sites\Domain\Site;
use Doctrine\DBAL\Connection;

final readonly class DbalSites implements SiteRepository, SiteDirectory
{
    public function __construct(private Connection $connection)
    {
    }

    public function save(Site $site): void
    {
        $this->connection->executeStatement(
            <<<'SQL'
                INSERT INTO sites_site (id, name, address, latitude, longitude, radius_m, active) VALUES (?, ?, ?, ?, ?, ?, ?)
                ON CONFLICT (id) DO UPDATE SET
                    name = EXCLUDED.name, address = EXCLUDED.address, latitude = EXCLUDED.latitude,
                    longitude = EXCLUDED.longitude, radius_m = EXCLUDED.radius_m, active = EXCLUDED.active
                SQL,
            [$site->id, $site->name, $site->address, $site->latitude, $site->longitude, $site->radiusMeters, $site->active ? 'true' : 'false'],
        );
    }

    public function get(string $siteId): SiteInfo
    {
        $row = $this->connection->fetchAssociative('SELECT * FROM sites_site WHERE id = ?', [$siteId]);

        return false === $row ? throw new NotFound('site_not_found', 'Об’єкт не знайдено') : self::map($row);
    }

    public function all(): array
    {
        $sites = [];
        foreach ($this->connection->fetchAllAssociative('SELECT * FROM sites_site ORDER BY name COLLATE "uk-x-icu"') as $row) {
            $site = self::map($row);
            $sites[$site->id] = $site;
        }

        return $sites;
    }

    /** @param array<string, mixed> $values */
    private static function map(array $values): SiteInfo
    {
        $row = new Row($values);

        return new SiteInfo(
            $row->string('id'),
            $row->string('name'),
            $row->string('address'),
            $row->float('latitude'),
            $row->float('longitude'),
            $row->int('radius_m'),
            $row->bool('active'),
        );
    }
}
