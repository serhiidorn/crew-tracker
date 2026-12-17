<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Shared\Infrastructure\ApiError;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;
use Symfony\Component\Security\Http\Event\LogoutEvent;

/** JSON answers for the admin login, logout and expired sessions. */
final readonly class LoginResponder implements AuthenticationSuccessHandlerInterface, AuthenticationFailureHandlerInterface, AuthenticationEntryPointInterface
{
    public function onAuthenticationSuccess(Request $request, TokenInterface $token): Response
    {
        return new Response(status: 204);
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        return $exception instanceof TooManyLoginAttemptsAuthenticationException
            ? ApiError::response(429, 'too_many_requests', 'Забагато спроб, зачекайте хвилину')
            : ApiError::response(401, 'bad_credentials', 'Неправильний логін або пароль');
    }

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        return ApiError::response(401, 'unauthorized', 'Увійдіть ще раз');
    }

    #[AsEventListener]
    public function onLogout(LogoutEvent $event): void
    {
        $event->setResponse(new Response(status: 204));
    }
}
