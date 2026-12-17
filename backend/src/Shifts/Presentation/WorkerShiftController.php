<?php

declare(strict_types=1);

namespace App\Shifts\Presentation;

use App\Identity\Contract\AuthenticatedPerson;
use App\Shared\Domain\Month;
use App\Shifts\Application\AddPhoto;
use App\Shifts\Application\MarkShift;
use App\Shifts\Application\ShiftQuery;
use App\Shifts\Application\ShiftView;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Attribute\MapUploadedFile;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Constraints as Assert;

#[Route('/api/app/shifts', requirements: ['id' => Requirement::UUID, 'photoId' => Requirement::UUID])]
final readonly class WorkerShiftController
{
    public function __construct(private MarkShift $marks, private ShiftQuery $shifts)
    {
    }

    #[Route('/current', methods: ['GET'])]
    public function current(#[CurrentUser] AuthenticatedPerson $person): JsonResponse
    {
        return new JsonResponse(['shift' => $this->openShift($person)]);
    }

    #[Route('', methods: ['GET'])]
    public function month(#[CurrentUser] AuthenticatedPerson $person, Request $request): JsonResponse
    {
        $month = Month::fromString($request->query->getString('month'));

        return new JsonResponse(['shifts' => $this->shifts->inMonth($month, $person->personId())]);
    }

    #[Route('/{id}/start', methods: ['PUT'])]
    public function start(string $id, #[CurrentUser] AuthenticatedPerson $person, #[MapRequestPayload] MarkRequest $mark): JsonResponse
    {
        $this->marks->start(
            $mark->toInput($person->personId(), strtolower($id)),
            $mark->siteId ?? throw new BadRequestHttpException('siteId is required'),
        );

        return new JsonResponse(['shift' => $this->openShift($person)]);
    }

    #[Route('/{id}/finish', methods: ['PUT'])]
    public function finish(string $id, #[CurrentUser] AuthenticatedPerson $person, #[MapRequestPayload] MarkRequest $mark): JsonResponse
    {
        $this->marks->finish($mark->toInput($person->personId(), strtolower($id)));

        return new JsonResponse(['shift' => $this->openShift($person)]);
    }

    #[Route('/{id}/photos/{photoId}', methods: ['POST'])]
    public function photo(
        string $id,
        string $photoId,
        #[CurrentUser] AuthenticatedPerson $person,
        AddPhoto $photos,
        #[MapUploadedFile([new Assert\NotNull(), new Assert\File(maxSize: '8M')])] UploadedFile $photo,
    ): JsonResponse {
        $photos->handle($person->personId(), strtolower($id), strtolower($photoId), $photo->getPathname());

        return new JsonResponse(['shift' => $this->openShift($person)], 201);
    }

    private function openShift(AuthenticatedPerson $person): ?ShiftView
    {
        return $this->shifts->open($person->personId())[0] ?? null;
    }
}
