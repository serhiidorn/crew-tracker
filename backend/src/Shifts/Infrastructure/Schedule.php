<?php

declare(strict_types=1);

namespace App\Shifts\Infrastructure;

use App\Shifts\Application\DetectProblems;
use App\Shifts\Application\LocationRetention;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Scheduler\Attribute\AsCronTask;

final readonly class Schedule
{
    public function __construct(
        private DetectProblems $problems,
        private LocationRetention $retention,
        private ClockInterface $clock,
        #[Autowire(env: 'int:LOCATION_RETENTION_DAYS')] private int $retentionDays,
    ) {
    }

    #[AsCronTask('* * * * *')]
    public function detectProblems(): void
    {
        $this->problems->run();
    }

    #[AsCronTask('15 3 * * *')]
    public function eraseOldLocations(): void
    {
        $this->retention->eraseBefore($this->clock->now()->modify("-{$this->retentionDays} days"));
    }
}
