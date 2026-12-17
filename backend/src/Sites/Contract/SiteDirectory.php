<?php

declare(strict_types=1);

namespace App\Sites\Contract;

interface SiteDirectory
{
    /** @throws \App\Shared\Domain\NotFound */
    public function get(string $siteId): SiteInfo;

    /** @return array<string, SiteInfo> keyed by id, ordered by name, closed ones included */
    public function all(): array;
}
