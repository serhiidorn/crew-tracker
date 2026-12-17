<?php

declare(strict_types=1);

namespace App\Sites\Application;

use App\Sites\Domain\Site;

interface SiteRepository
{
    public function save(Site $site): void;
}
