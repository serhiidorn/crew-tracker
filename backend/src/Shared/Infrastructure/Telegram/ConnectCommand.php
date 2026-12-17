<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Telegram;

use App\Shared\Application\Settings;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand('telegram:connect', 'Points the bot at a temporary address, or detaches it when no address is given')]
final readonly class ConnectCommand
{
    private const int ATTEMPTS = 12;

    public function __construct(
        private TelegramApi $api,
        private Settings $settings,
        #[Autowire(env: 'TELEGRAM_WEBHOOK_SECRET')] #[\SensitiveParameter] private string $webhookSecret,
    ) {
    }

    public function __invoke(SymfonyStyle $io, #[Argument('HTTPS address of the tunnel')] ?string $url = null): int
    {
        if (null === $url) {
            $this->settings->set(Settings::MINI_APP_URL, null);
            $this->api->call('deleteWebhook');
            $this->api->call('setChatMenuButton', ['menu_button' => ['type' => 'default']]);
            $io->success('The bot is disconnected from the tunnel');

            return Command::SUCCESS;
        }

        $url = rtrim($url, '/');
        if (!str_starts_with($url, 'https://') || !$this->setWebhook($io, $url)) {
            $io->error('Failed. Run bin/app tunnel again');

            return Command::FAILURE;
        }
        $appUrl = "$url/app/";
        $this->api->call('setChatMenuButton', ['menu_button' => ['type' => 'web_app', 'text' => 'Зміна', 'web_app' => ['url' => $appUrl]]]);
        $this->api->call('setMyCommands', ['commands' => [['command' => 'start', 'description' => 'Відкрити застосунок']]]);
        $this->settings->set(Settings::MINI_APP_URL, $appUrl);
        $io->success("Mini App: $appUrl");

        return Command::SUCCESS;
    }

    /** A new tunnel address takes a while to reach Telegram, so keep trying for about a minute. */
    private function setWebhook(SymfonyStyle $io, string $url): bool
    {
        for ($attempt = 1; $attempt <= self::ATTEMPTS; ++$attempt) {
            try {
                $this->api->call('setWebhook', [
                    'url' => "$url/api/telegram/webhook",
                    'secret_token' => $this->webhookSecret,
                    'allowed_updates' => ['message'],
                ]);

                return true;
            } catch (TelegramException $e) {
                $io->writeln(\sprintf('Telegram cannot see the address yet (%d/%d): %s', $attempt, self::ATTEMPTS, $e->getMessage()));
                sleep(5);
            }
        }

        return false;
    }
}
