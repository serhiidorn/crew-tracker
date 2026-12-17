<?php

declare(strict_types=1);

namespace App\Sites\Application;

use App\Shared\Application\AuditLog;
use App\Shared\Application\Transaction;
use App\Sites\Domain\Site;

/** Creates or changes a site. Marks already made keep the decision taken with the old point and radius. */
final readonly class SaveSite
{
    public function __construct(private SiteRepository $sites, private Transaction $transaction, private AuditLog $audit)
    {
    }

    public function handle(
        string $actorId,
        string $id,
        string $name,
        string $address,
        float $latitude,
        float $longitude,
        int $radiusMeters,
        bool $active,
    ): void {
        $site = new Site($id, trim($name), trim($address), $latitude, $longitude, $radiusMeters, $active);

        $this->transaction->run(function () use ($actorId, $site): void {
            $this->sites->save($site);
            $this->audit->record($actorId, 'site_saved', \sprintf(
                'Об’єкт %s: радіус %d м, %s', $site->name, $site->radiusMeters, $site->active ? 'працює' : 'закрито',
            ));
        });
    }
}
