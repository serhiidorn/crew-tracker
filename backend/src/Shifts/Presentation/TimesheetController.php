<?php

declare(strict_types=1);

namespace App\Shifts\Presentation;

use App\Identity\Contract\AuthenticatedPerson;
use App\Identity\Contract\PersonDirectory;
use App\Shared\Domain\Month;
use App\Shifts\Application\CorrectShift;
use App\Shifts\Application\DayOverview;
use App\Shifts\Application\LiveMap;
use App\Shifts\Application\ReviewTimesheet;
use App\Shifts\Application\ShiftQuery;
use App\Shifts\Application\TimesheetOverview;
use App\Shifts\Application\TimesheetState;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin', requirements: ['id' => Requirement::UUID, 'personId' => Requirement::UUID, 'month' => '20\d\d-\d\d'])]
final readonly class TimesheetController
{
    public function __construct(private ReviewTimesheet $review, private CorrectShift $corrections)
    {
    }

    #[Route('/map', methods: ['GET'])]
    public function map(#[CurrentUser] AuthenticatedPerson $viewer, LiveMap $map): JsonResponse
    {
        return new JsonResponse($map->now($viewer));
    }

    #[Route('/overview', methods: ['GET'])]
    public function overview(#[CurrentUser] AuthenticatedPerson $viewer, DayOverview $overview): JsonResponse
    {
        return new JsonResponse($overview->today($viewer));
    }

    #[Route('/timesheets/{month}', methods: ['GET'])]
    public function month(string $month, #[CurrentUser] AuthenticatedPerson $viewer, TimesheetOverview $overview): JsonResponse
    {
        return new JsonResponse(['rows' => $overview->month($viewer, Month::fromString($month))]);
    }

    #[Route('/timesheets/{month}/{personId}', methods: ['GET'])]
    public function person(
        string $month,
        string $personId,
        #[CurrentUser] AuthenticatedPerson $viewer,
        ShiftQuery $shifts,
        PersonDirectory $people,
    ): JsonResponse {
        $person = $people->getVisibleTo($viewer, $personId);
        $period = Month::fromString($month);

        return new JsonResponse([
            'personId' => $person->id,
            'name' => $person->name,
            'timesheet' => $shifts->timesheets($period)[$person->id] ?? new TimesheetState(),
            'shifts' => $shifts->inMonth($period, $person->id),
        ]);
    }

    #[Route('/timesheets/{month}/{personId}/submit', methods: ['POST'])]
    public function submit(string $month, string $personId, #[CurrentUser] AuthenticatedPerson $actor): Response
    {
        $this->review->submit($actor, $personId, Month::fromString($month));

        return new Response(status: 204);
    }

    #[Route('/timesheets/{month}/{personId}/approve', methods: ['POST'])]
    #[IsGranted('ROLE_OWNER')]
    public function approve(string $month, string $personId, #[CurrentUser] AuthenticatedPerson $actor): Response
    {
        $this->review->approve($actor, $personId, Month::fromString($month));

        return new Response(status: 204);
    }

    #[Route('/timesheets/{month}/{personId}/reopen', methods: ['POST'])]
    #[IsGranted('ROLE_OWNER')]
    public function reopen(
        string $month,
        string $personId,
        #[CurrentUser] AuthenticatedPerson $actor,
        #[MapRequestPayload] ReasonRequest $body,
    ): Response {
        $this->review->reopen($actor, $personId, Month::fromString($month), $body->reason);

        return new Response(status: 204);
    }

    #[Route('/shifts/{id}', methods: ['PUT'])]
    public function correct(string $id, #[CurrentUser] AuthenticatedPerson $actor, #[MapRequestPayload] ShiftPeriodRequest $body): Response
    {
        $this->corrections->correct($actor, strtolower($id), $body->startedAt, $body->finishedAt, $body->reason);

        return new Response(status: 204);
    }

    #[Route('/shifts/{id}', methods: ['POST'])]
    public function enter(string $id, #[CurrentUser] AuthenticatedPerson $actor, #[MapRequestPayload] ShiftPeriodRequest $body): Response
    {
        if (null === $body->personId || null === $body->siteId) {
            throw new BadRequestHttpException('personId and siteId are required');
        }
        $this->corrections->enter($actor, strtolower($id), $body->personId, $body->siteId, $body->startedAt, $body->finishedAt, $body->reason);

        return new Response(status: 201);
    }
}
