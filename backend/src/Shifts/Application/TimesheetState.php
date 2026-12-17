<?php

declare(strict_types=1);

namespace App\Shifts\Application;

final readonly class TimesheetState
{
    public function __construct(public string $status = 'open', public ?string $note = null)
    {
    }
}
