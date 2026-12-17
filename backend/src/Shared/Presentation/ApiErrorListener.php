<?php

declare(strict_types=1);

namespace App\Shared\Presentation;

use App\Shared\Domain\DomainError;
use App\Shared\Domain\NotFound;
use App\Shared\Infrastructure\ApiError;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/** One error shape for the whole API: {"error": {"code", "message", "fields"}}. */
#[AsEventListener(priority: -10)]
final readonly class ApiErrorListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api/')) {
            return;
        }
        $exception = $event->getThrowable();

        if ($exception instanceof DomainError) {
            $status = $exception instanceof NotFound ? 404 : 409;
            $event->setResponse(ApiError::response($status, $exception->reason, $exception->getMessage()));

            return;
        }
        if (!$exception instanceof HttpExceptionInterface) {
            return;
        }

        $fields = [];
        $previous = $exception->getPrevious();
        if ($previous instanceof ValidationFailedException) {
            foreach ($previous->getViolations() as $violation) {
                $fields[$violation->getPropertyPath()] ??= (string) $violation->getMessage();
            }
        }
        $status = $exception->getStatusCode();
        $response = match (true) {
            [] !== $fields => ApiError::response($status, 'invalid', 'Перевірте заповнені поля', $fields),
            401 === $status => ApiError::response($status, 'unauthorized', 'Увійдіть ще раз'),
            403 === $status => ApiError::response($status, 'forbidden', 'Немає доступу'),
            404 === $status => ApiError::response($status, 'not_found', 'Не знайдено'),
            429 === $status => ApiError::response($status, 'too_many_requests', 'Забагато спроб, зачекайте'),
            default => ApiError::response($status, 'bad_request', 'Некоректний запит'),
        };
        $response->headers->add($exception->getHeaders());
        $event->setResponse($response);
    }
}
