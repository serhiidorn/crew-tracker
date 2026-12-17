<?php

declare(strict_types=1);

namespace App\Identity\Contract;

/** Who makes the request. Any module gets it in a controller through #[CurrentUser]. */
interface AuthenticatedPerson
{
    public function personId(): string;

    public function isOwner(): bool;

    /** Whose data is visible: null for the owner (whole company), their own crew for a foreman. */
    public function visibleCrewId(): ?string;
}
