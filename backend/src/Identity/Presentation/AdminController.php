<?php

declare(strict_types=1);

namespace App\Identity\Presentation;

use App\Identity\Application\ManagePeople;
use App\Identity\Application\PersonRepository;
use App\Identity\Contract\AuthenticatedPerson;
use App\Identity\Contract\PersonDirectory;
use App\Identity\Contract\PersonInfo;
use App\Shared\Application\AuditEntry;
use App\Shared\Application\AuditQuery;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Mercure\Authorization;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin', requirements: ['id' => Requirement::UUID])]
final readonly class AdminController
{
    private const int AUDIT_PAGE = 50;

    public function __construct(private PersonDirectory $people, private ManagePeople $manage)
    {
    }

    /** Also hands out the cookie that lets this browser listen to live updates. */
    #[Route('/me', methods: ['GET'])]
    public function me(Request $request, #[CurrentUser] AuthenticatedPerson $person, Authorization $mercure): JsonResponse
    {
        $mercure->setCookie($request, ['shifts']);
        $info = $this->people->get($person->personId());

        return new JsonResponse(['id' => $info->id, 'name' => $info->name, 'role' => $info->role, 'crewName' => $info->crewName]);
    }

    #[Route('/people', methods: ['GET'])]
    public function people(#[CurrentUser] AuthenticatedPerson $viewer): JsonResponse
    {
        return new JsonResponse(['people' => array_map(static fn (PersonInfo $person): array => [
            'id' => $person->id,
            'name' => $person->name,
            'role' => $person->role,
            'crewId' => $person->crewId,
            'crewName' => $person->crewName,
            'active' => $person->active,
            'connected' => null !== $person->telegramId,
        ], array_values($this->people->all($viewer->visibleCrewId())))]);
    }

    #[Route('/crews', methods: ['GET'])]
    public function crews(PersonRepository $repository): JsonResponse
    {
        return new JsonResponse(['crews' => $repository->crews()]);
    }

    #[Route('/people/{id}', methods: ['PUT'])]
    #[IsGranted('ROLE_OWNER')]
    public function savePerson(string $id, #[CurrentUser] AuthenticatedPerson $actor, #[MapRequestPayload] PersonRequest $body): Response
    {
        $this->manage->savePerson(
            $actor->personId(), strtolower($id), $body->name, $body->role, $body->crewId, $body->active, $body->login, $body->password,
        );

        return new Response(status: 204);
    }

    #[Route('/crews/{id}', methods: ['PUT'])]
    #[IsGranted('ROLE_OWNER')]
    public function saveCrew(string $id, #[CurrentUser] AuthenticatedPerson $actor, #[MapRequestPayload] CrewRequest $body): Response
    {
        $this->manage->saveCrew($actor->personId(), strtolower($id), $body->name, $body->workStart, $body->workDays);

        return new Response(status: 204);
    }

    #[Route('/people/{id}/invitation', methods: ['POST'])]
    #[IsGranted('ROLE_OWNER')]
    public function invite(
        string $id,
        #[CurrentUser] AuthenticatedPerson $actor,
        #[Autowire(env: 'TELEGRAM_BOT_USERNAME')] string $bot,
    ): JsonResponse {
        $code = $this->manage->invite($actor->personId(), strtolower($id));

        return new JsonResponse(['code' => $code, 'link' => "https://t.me/$bot?start=$code"], 201);
    }

    #[Route('/audit', methods: ['GET'])]
    #[IsGranted('ROLE_OWNER')]
    public function audit(Request $request, AuditQuery $audit): JsonResponse
    {
        $before = $request->query->getInt('before');
        $entries = $audit->latest($before > 0 ? $before : null, self::AUDIT_PAGE);
        $people = $this->people->all();

        return new JsonResponse([
            'entries' => array_map(static fn (AuditEntry $entry): array => [
                ...get_object_vars($entry),
                'actorName' => $people[$entry->actorId]->name ?? '',
            ], $entries),
            'hasMore' => self::AUDIT_PAGE === \count($entries),
        ]);
    }
}
