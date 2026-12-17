<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\Application\PersonRepository;
use App\Identity\Application\TelegramIdentity;
use App\Shared\Domain\RuleViolation;
use App\Shared\Infrastructure\ApiError;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

/** Every Mini App request carries initData, its Telegram signature is checked each time. */
final class TelegramAuthenticator extends AbstractAuthenticator
{
    public const string SCHEME = 'tma ';

    public function __construct(private readonly TelegramIdentity $telegram, private readonly PersonRepository $people)
    {
    }

    public function supports(Request $request): bool
    {
        return true;
    }

    public function authenticate(Request $request): SelfValidatingPassport
    {
        $header = (string) $request->headers->get('Authorization');
        try {
            $telegramId = $this->telegram->verify(str_starts_with($header, self::SCHEME) ? substr($header, \strlen(self::SCHEME)) : '');
        } catch (RuleViolation $e) {
            throw new CustomUserMessageAuthenticationException($e->getMessage(), ['code' => $e->reason]);
        }

        $person = $this->people->findByTelegramId($telegramId);
        if (null === $person || '' === $person->id) {
            throw new CustomUserMessageAuthenticationException('Потрібне запрошення', ['code' => 'not_invited']);
        }
        if (!$person->isActive()) {
            throw new CustomUserMessageAuthenticationException('Доступ вимкнено, зверніться до власника', ['code' => 'person_inactive']);
        }
        $user = new SecurityUser($person->id, $person->id, $person->role(), $person->crewId());

        return new SelfValidatingPassport(new UserBadge($person->id, static fn (): SecurityUser => $user));
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): JsonResponse
    {
        $code = $exception->getMessageData()['code'] ?? 'unauthorized';

        return ApiError::response(401, \is_string($code) ? $code : 'unauthorized', $exception->getMessageKey());
    }
}
