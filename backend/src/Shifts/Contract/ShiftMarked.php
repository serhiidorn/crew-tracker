<?php

declare(strict_types=1);

namespace App\Shifts\Contract;

use App\Shared\Domain\IntegrationEvent;

/** A worker started or finished a shift. */
final readonly class ShiftMarked implements IntegrationEvent
{
    public const string START = 'start';
    public const string FINISH = 'finish';

    public function __construct(
        public string $shiftId,
        public string $personId,
        public string $siteId,
        public string $kind,
        public \DateTimeImmutable $at,
        public bool $offSite,
        public ?int $distanceMeters,
        public bool $deferred,
    ) {
    }
}
