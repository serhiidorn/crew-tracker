<?php

declare(strict_types=1);

namespace App\Shifts\Domain;

enum TimesheetStatus: string
{
    case Open = 'open';
    case Submitted = 'submitted';
    case Approved = 'approved';
}
