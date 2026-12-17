<?php

declare(strict_types=1);

namespace App\Shared\Application;

interface TelegramBot
{
    /** Plain text message. The button opens the Mini App when its address is known. */
    public function send(int $chatId, string $text, bool $withAppButton = false): void;
}
