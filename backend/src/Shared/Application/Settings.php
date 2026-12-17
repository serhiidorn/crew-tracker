<?php

declare(strict_types=1);

namespace App\Shared\Application;

interface Settings
{
    /** Public HTTPS address of the Mini App, set by bin/app tunnel. */
    public const string MINI_APP_URL = 'mini_app_url';

    public function get(string $name): ?string;

    public function set(string $name, ?string $value): void;
}
