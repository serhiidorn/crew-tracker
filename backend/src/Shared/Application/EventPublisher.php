<?php

declare(strict_types=1);

namespace App\Shared\Application;

use App\Shared\Domain\IntegrationEvent;

interface EventPublisher
{
    public function publish(IntegrationEvent $event): void;
}
