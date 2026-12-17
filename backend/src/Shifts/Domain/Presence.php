<?php

declare(strict_types=1);

namespace App\Shifts\Domain;

enum Presence: string
{
    case OnSite = 'on_site';
    case Uncertain = 'uncertain';
    case OffSite = 'off_site';
    /** Time entered by the foreman, no location. */
    case Manual = 'manual';
}
