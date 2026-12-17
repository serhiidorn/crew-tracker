<?php

declare(strict_types=1);

namespace App\Shifts\Application;

final readonly class ShiftView
{
    /**
     * @param string       $date   Kyiv day the shift started, Y-m-d
     * @param list<string> $photos
     */
    public function __construct(
        public string $id,
        public string $personId,
        public string $siteId,
        public string $siteName,
        public string $date,
        public string $startedAt,
        public ?string $finishedAt,
        public ?int $minutes,
        public MarkView $start,
        public ?MarkView $finish,
        public ?string $correctionReason,
        public array $photos,
    ) {
    }

    public function needsAttention(): bool
    {
        return $this->start->needsAttention() || true === $this->finish?->needsAttention();
    }
}
