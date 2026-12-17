<?php

declare(strict_types=1);

namespace App\Shifts\Application;

interface PhotoStorage
{
    /**
     * Checks that the file is a photo, downsizes it and strips metadata, including the place it was taken.
     *
     * @throws \App\Shared\Domain\RuleViolation
     */
    public function store(string $photoId, string $sourcePath): void;

    /** Path to the stored JPEG. */
    public function path(string $photoId): string;
}
