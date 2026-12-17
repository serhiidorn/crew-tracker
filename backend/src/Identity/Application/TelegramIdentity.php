<?php

declare(strict_types=1);

namespace App\Identity\Application;

interface TelegramIdentity
{
    /**
     * Telegram user id from initData signed by Telegram.
     *
     * @throws \App\Shared\Domain\RuleViolation when the signature is wrong or too old
     */
    public function verify(string $initData): int;
}
