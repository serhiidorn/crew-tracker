<?php

declare(strict_types=1);

namespace App\Payroll\Domain;

enum EntryKind: string
{
    case Advance = 'advance';
    case Payout = 'payout';
}
