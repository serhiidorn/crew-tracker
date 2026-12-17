<?php

declare(strict_types=1);

namespace App\Notifications\Application;

interface SentLog
{
    /** @return bool true only the first time for this event and chat */
    public function markSent(string $eventKey, int $chatId): bool;
}
