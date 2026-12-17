<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Shared\Application\TelegramBot;

final class RecordingBot implements TelegramBot
{
    /** @var list<array{int, string}> */
    public array $sent = [];
    public bool $broken = false;

    public function send(int $chatId, string $text, bool $withAppButton = false): void
    {
        if ($this->broken) {
            throw new \RuntimeException('Telegram is down');
        }
        $this->sent[] = [$chatId, $text];
    }
}
