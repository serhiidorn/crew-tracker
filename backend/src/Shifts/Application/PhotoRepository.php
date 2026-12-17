<?php

declare(strict_types=1);

namespace App\Shifts\Application;

interface PhotoRepository
{
    public function count(string $shiftId): int;

    /** @return bool false if the photo already exists */
    public function add(string $photoId, string $shiftId, \DateTimeImmutable $takenAt): bool;

    /** Who the shift belongs to, null if there is no such photo. */
    public function ownerOf(string $photoId): ?string;
}
