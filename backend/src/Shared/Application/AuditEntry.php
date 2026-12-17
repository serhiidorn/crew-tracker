<?php

declare(strict_types=1);

namespace App\Shared\Application;

final readonly class AuditEntry
{
    public function __construct(
        public int $id,
        public string $at,
        public string $actorId,
        public string $action,
        public string $summary,
    ) {
    }
}
