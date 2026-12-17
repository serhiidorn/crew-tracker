<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/** Event for other modules. Queued in the same transaction as the change itself. */
interface IntegrationEvent
{
}
