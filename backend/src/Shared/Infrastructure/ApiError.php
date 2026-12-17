<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure;

use Symfony\Component\HttpFoundation\JsonResponse;

/** One error shape for the whole API: {"error": {"code", "message", "fields"}}. */
final class ApiError
{
    /** @param array<string, string> $fields */
    public static function response(int $status, string $code, string $message, array $fields = []): JsonResponse
    {
        return new JsonResponse(['error' => ['code' => $code, 'message' => $message, 'fields' => (object) $fields]], $status);
    }
}
