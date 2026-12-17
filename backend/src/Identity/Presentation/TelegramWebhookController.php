<?php

declare(strict_types=1);

namespace App\Identity\Presentation;

use App\Identity\Application\AcceptInvitation;
use App\Shared\Application\TelegramBot;
use App\Shared\Domain\DomainError;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

/** Handles /start and /start CODE, the code comes from the invitation link. */
final readonly class TelegramWebhookController
{
    public function __construct(
        private AcceptInvitation $invitations,
        private TelegramBot $bot,
        private RateLimiterFactoryInterface $invitationLimiter,
        #[Autowire(env: 'TELEGRAM_WEBHOOK_SECRET')] #[\SensitiveParameter] private string $secret,
    ) {
    }

    #[Route('/api/telegram/webhook', methods: ['POST'])]
    public function __invoke(Request $request): Response
    {
        if ('' === $this->secret || !hash_equals($this->secret, (string) $request->headers->get('X-Telegram-Bot-Api-Secret-Token'))) {
            throw new NotFoundHttpException();
        }

        $update = json_decode($request->getContent(), true);
        $message = \is_array($update) ? ($update['message'] ?? null) : null;
        $chat = \is_array($message) ? ($message['chat'] ?? null) : null;
        $text = \is_array($message) ? ($message['text'] ?? null) : null;
        // In a private chat the chat id equals the user id, groups are ignored.
        if (\is_array($chat) && \is_int($chat['id'] ?? null) && 'private' === ($chat['type'] ?? null)
            && \is_string($text) && 1 === preg_match('~^/start(?:\s+(\S{1,64}))?$~', trim($text), $match)) {
            $this->bot->send($chat['id'], $this->reply($chat['id'], $match[1] ?? null), withAppButton: true);
        }

        return new Response(status: 204);
    }

    private function reply(int $telegramId, ?string $code): string
    {
        if (null === $code) {
            return 'Вітаємо! Тут відмічають початок і кінець зміни. Якщо ви ще не підключені, попросіть у власника посилання-запрошення.';
        }
        if (!$this->invitationLimiter->create((string) $telegramId)->consume()->isAccepted()) {
            throw new TooManyRequestsHttpException();
        }
        try {
            $name = $this->invitations->handle($code, $telegramId);
        } catch (DomainError $e) {
            return $e->getMessage().'.';
        }

        return "$name, вас підключено. Відкривайте застосунок, коли прийдете на об’єкт.";
    }
}
