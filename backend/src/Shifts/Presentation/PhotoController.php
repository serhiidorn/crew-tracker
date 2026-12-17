<?php

declare(strict_types=1);

namespace App\Shifts\Presentation;

use App\Identity\Contract\AuthenticatedPerson;
use App\Identity\Contract\PersonDirectory;
use App\Shifts\Application\PhotoRepository;
use App\Shifts\Application\PhotoStorage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class PhotoController
{
    public function __construct(private PhotoRepository $photos, private PhotoStorage $storage, private PersonDirectory $people)
    {
    }

    #[Route('/api/app/photos/{id}', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    public function own(string $id, #[CurrentUser] AuthenticatedPerson $person): BinaryFileResponse
    {
        if ($this->photos->ownerOf($id) !== $person->personId()) {
            throw new NotFoundHttpException();
        }

        return $this->file($id);
    }

    #[Route('/api/admin/photos/{id}', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    public function forSupervisor(string $id, #[CurrentUser] AuthenticatedPerson $person): BinaryFileResponse
    {
        $this->people->getVisibleTo($person, $this->photos->ownerOf($id) ?? throw new NotFoundHttpException());

        return $this->file($id);
    }

    private function file(string $id): BinaryFileResponse
    {
        $path = $this->storage->path(strtolower($id));
        if (!is_file($path)) {
            throw new NotFoundHttpException();
        }

        return new BinaryFileResponse($path, headers: [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
