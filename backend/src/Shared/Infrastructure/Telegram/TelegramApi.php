<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Telegram;

use App\Shared\Application\Settings;
use App\Shared\Application\TelegramBot;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class TelegramApi implements TelegramBot
{
    public function __construct(
        private HttpClientInterface $http,
        private Settings $settings,
        private LoggerInterface $logger,
        #[Autowire(env: 'TELEGRAM_BOT_TOKEN')] #[\SensitiveParameter] private string $token,
    ) {
    }

    public function send(int $chatId, string $text, bool $withAppButton = false): void
    {
        $message = ['chat_id' => $chatId, 'text' => $text];
        $url = $withAppButton ? $this->settings->get(Settings::MINI_APP_URL) : null;
        if (null !== $url) {
            $message['reply_markup'] = ['inline_keyboard' => [[['text' => 'Відкрити застосунок', 'web_app' => ['url' => $url]]]]];
        }

        try {
            $this->call('sendMessage', $message);
        } catch (TelegramException $e) {
            // 400 and 403: the chat is gone or the bot is blocked. Retrying would never help.
            if (!\in_array($e->getCode(), [400, 403], true)) {
                throw $e;
            }
            $this->logger->warning('Telegram message was not delivered: {reason}', ['reason' => $e->getMessage()]);
        }
    }

    /** @param array<string, mixed> $params */
    public function call(string $method, array $params = []): void
    {
        if ('' === $this->token) {
            throw new TelegramException('TELEGRAM_BOT_TOKEN is empty');
        }
        try {
            $response = $this->http->request('POST', "https://api.telegram.org/bot{$this->token}/$method", [
                'json' => (object) $params,
                'timeout' => 10,
            ]);
            $status = $response->getStatusCode();
            $answer = $response->toArray(false);
        } catch (\Throwable $e) {
            // The original message contains the address with the token, so it must not reach the logs.
            throw new TelegramException('Telegram is unreachable: '.$e::class);
        }
        if (200 !== $status) {
            $reason = $answer['description'] ?? null;
            throw new TelegramException(\is_string($reason) ? $reason : 'Unknown error', $status);
        }
    }
}
