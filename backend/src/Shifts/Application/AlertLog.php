<?php

declare(strict_types=1);

namespace App\Shifts\Application;

interface AlertLog
{
    /** @return bool true only the first time for this pair */
    public function raiseOnce(string $kind, string $subject): bool;
}
