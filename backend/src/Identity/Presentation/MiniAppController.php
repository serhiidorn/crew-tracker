<?php

declare(strict_types=1);

namespace App\Identity\Presentation;

use App\Identity\Application\AcceptInvitation;
use App\Identity\Application\TelegramIdentity;
use App\Identity\Contract\AuthenticatedPerson;
use App\Identity\Contract\PersonDirectory;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class MiniAppController
{
    #[Route('/api/app/me', methods: ['GET'])]
    public function me(#[CurrentUser] AuthenticatedPerson $person, PersonDirectory $people): JsonResponse
    {
        $info = $people->get($person->personId());

        return new JsonResponse(['name' => $info->name, 'role' => $info->role, 'crewName' => $info->crewName, 'workStart' => $info->workStart]);
    }

    /** Public route: the caller is proven by Telegram but is not tied to a person yet. */
    #[Route('/api/invitation', methods: ['POST'])]
    public function accept(
        Request $request,
        #[MapRequestPayload] InvitationRequest $body,
        TelegramIdentity $telegram,
        AcceptInvitation $invitations,
        RateLimiterFactoryInterface $invitationLimiter,
    ): JsonResponse {
        $telegramId = $telegram->verify(substr((string) $request->headers->get('Authorization'), 4));
        if (!$invitationLimiter->create((string) $telegramId)->consume()->isAccepted()) {
            throw new TooManyRequestsHttpException();
        }

        return new JsonResponse(['name' => $invitations->handle($body->code, $telegramId)]);
    }
}
