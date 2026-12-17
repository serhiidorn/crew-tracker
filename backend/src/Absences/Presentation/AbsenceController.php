<?php

declare(strict_types=1);

namespace App\Absences\Presentation;

use App\Absences\Application\AbsenceList;
use App\Absences\Application\DecideAbsence;
use App\Absences\Application\RequestAbsence;
use App\Identity\Contract\AuthenticatedPerson;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route(requirements: ['id' => Requirement::UUID])]
final readonly class AbsenceController
{
    #[Route('/api/app/absences', methods: ['GET'])]
    public function own(#[CurrentUser] AuthenticatedPerson $person, AbsenceList $list): JsonResponse
    {
        return new JsonResponse(['absences' => $list->own($person->personId())]);
    }

    #[Route('/api/app/absences/{id}', methods: ['PUT'])]
    public function file(string $id, #[CurrentUser] AuthenticatedPerson $person, #[MapRequestPayload] AbsenceRequestBody $body, RequestAbsence $absences): Response
    {
        $absences->file($person->personId(), strtolower($id), $body->from, $body->to, $body->comment);

        return new Response(status: 204);
    }

    #[Route('/api/app/absences/{id}', methods: ['DELETE'])]
    public function cancel(string $id, #[CurrentUser] AuthenticatedPerson $person, RequestAbsence $absences): Response
    {
        $absences->cancel($person->personId(), strtolower($id));

        return new Response(status: 204);
    }

    #[Route('/api/admin/absences', methods: ['GET'])]
    public function visible(#[CurrentUser] AuthenticatedPerson $viewer, AbsenceList $list): JsonResponse
    {
        return new JsonResponse(['absences' => $list->visibleTo($viewer)]);
    }

    #[Route('/api/admin/absences/{id}/decision', methods: ['POST'])]
    public function decide(string $id, #[CurrentUser] AuthenticatedPerson $actor, #[MapRequestPayload] DecisionBody $body, DecideAbsence $absences): Response
    {
        $absences->handle($actor, strtolower($id), $body->approve, $body->reason);

        return new Response(status: 204);
    }
}
