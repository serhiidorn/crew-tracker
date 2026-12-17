<?php

declare(strict_types=1);

namespace App\Identity\Domain;

enum Role: string
{
    case Worker = 'worker';
    case Foreman = 'foreman';
    case Owner = 'owner';
}
