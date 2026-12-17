<?php

declare(strict_types=1);

namespace App\Shifts\Application;

interface LocationRetention
{
    /** Erases coordinates of old marks. The decision and the distance stay. */
    public function eraseBefore(\DateTimeImmutable $before): int;
}
