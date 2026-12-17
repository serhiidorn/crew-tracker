<?php

declare(strict_types=1);

namespace App\Shared\Application;

interface AuditQuery
{
    /**
     * @param int|null $before id of the last entry already shown
     *
     * @return list<AuditEntry> newest first
     */
    public function latest(?int $before, int $limit): array;
}
