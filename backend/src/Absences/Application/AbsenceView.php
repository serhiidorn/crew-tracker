<?php

declare(strict_types=1);

namespace App\Absences\Application;

use App\Absences\Domain\AbsenceRequest;

final readonly class AbsenceView
{
    private function __construct(
        public string $id,
        public string $personId,
        public string $from,
        public string $to,
        public string $comment,
        public string $status,
        public ?string $decisionNote,
    ) {
    }

    public static function of(AbsenceRequest $request): self
    {
        return new self(
            $request->id, $request->personId, $request->from, $request->to,
            $request->comment, $request->status()->value, $request->decisionNote(),
        );
    }
}
