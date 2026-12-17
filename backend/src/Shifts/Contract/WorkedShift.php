<?php

declare(strict_types=1);

namespace App\Shifts\Contract;

final readonly class WorkedShift
{
    /** @param string $date Kyiv day the shift started, Y-m-d */
    public function __construct(public string $personId, public string $date, public int $minutes)
    {
    }
}
