<?php

declare(strict_types=1);

namespace App\Sites\Presentation;

use App\Identity\Contract\AuthenticatedPerson;
use App\Sites\Application\SaveSite;
use App\Sites\Contract\SiteDirectory;
use App\Sites\Contract\SiteInfo;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final readonly class SiteController
{
    public function __construct(private SiteDirectory $sites)
    {
    }

    #[Route('/api/app/sites', methods: ['GET'])]
    public function forWorker(): JsonResponse
    {
        $active = array_filter($this->sites->all(), static fn (SiteInfo $site): bool => $site->active);

        return new JsonResponse(['sites' => array_map(
            static fn (SiteInfo $site): array => ['id' => $site->id, 'name' => $site->name, 'address' => $site->address],
            array_values($active),
        )]);
    }

    #[Route('/api/admin/sites', methods: ['GET'])]
    public function all(): JsonResponse
    {
        return new JsonResponse(['sites' => array_values($this->sites->all())]);
    }

    #[Route('/api/admin/sites/{id}', requirements: ['id' => Requirement::UUID], methods: ['PUT'])]
    #[IsGranted('ROLE_OWNER')]
    public function save(
        string $id,
        #[CurrentUser] AuthenticatedPerson $actor,
        #[MapRequestPayload] SiteRequest $body,
        SaveSite $sites,
    ): Response {
        $sites->handle(
            $actor->personId(), strtolower($id), $body->name, $body->address,
            $body->latitude, $body->longitude, $body->radiusMeters, $body->active,
        );

        return new Response(status: 204);
    }
}
