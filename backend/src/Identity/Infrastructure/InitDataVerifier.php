<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure;

use App\Identity\Application\TelegramIdentity;
use App\Shared\Domain\RuleViolation;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** https://core.telegram.org/bots/webapps#validating-data-received-via-the-mini-app */
final readonly class InitDataVerifier implements TelegramIdentity
{
    private const int MAX_AGE_SECONDS = 24 * 3600;
    private const int CLOCK_SKEW_SECONDS = 60;

    public function __construct(
        #[Autowire(env: 'TELEGRAM_BOT_TOKEN')] #[\SensitiveParameter] private string $botToken,
        private ClockInterface $clock,
    ) {
    }

    public function verify(string $initData): int
    {
        parse_str($initData, $fields);
        $hash = $fields['hash'] ?? null;
        unset($fields['hash']);
        if ('' === $this->botToken || !\is_string($hash) || !hash_equals($this->sign($fields), $hash)) {
            throw new RuleViolation('bad_signature', 'Відкрийте застосунок із Telegram');
        }

        $authDate = $fields['auth_date'] ?? null;
        $age = $this->clock->now()->getTimestamp() - (is_numeric($authDate) ? (int) $authDate : 0);
        if ($age > self::MAX_AGE_SECONDS || $age < -self::CLOCK_SKEW_SECONDS) {
            throw new RuleViolation('session_expired', 'Закрийте застосунок і відкрийте знову');
        }

        $user = \is_string($fields['user'] ?? null) ? json_decode($fields['user'], true) : null;
        $id = \is_array($user) ? ($user['id'] ?? null) : null;

        return \is_int($id) && $id > 0 ? $id : throw new RuleViolation('bad_signature', 'Відкрийте застосунок із Telegram');
    }

    /** @param array<mixed> $fields */
    public function sign(array $fields): string
    {
        ksort($fields);
        $lines = [];
        foreach ($fields as $name => $value) {
            $lines[] = $name.'='.(\is_string($value) ? $value : '');
        }

        return hash_hmac('sha256', implode("\n", $lines), hash_hmac('sha256', $this->botToken, 'WebAppData', true));
    }
}
