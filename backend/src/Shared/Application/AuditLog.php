<?php

declare(strict_types=1);

namespace App\Shared\Application;

/** Change log: who changed what and when. Written in the same transaction as the change. */
interface AuditLog
{
    public function record(string $actorId, string $action, string $summary): void;
}
