<?php

declare(strict_types=1);

namespace App\Identity\Domain;

use App\Shared\Domain\RuleViolation;

/** A crew and its schedule, used to tell who did not show up. Weekdays are 1-7, Monday first. */
final readonly class Crew
{
    /** @param list<int> $workDays */
    public function __construct(public string $id, public string $name, public string $workStart, public array $workDays)
    {
        if ('' === trim($name)) {
            throw new RuleViolation('name_required', 'Вкажіть назву бригади');
        }
        if (1 !== preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $workStart)) {
            throw new RuleViolation('bad_work_start', 'Час початку має бути у вигляді 08:00');
        }
        if ([] !== array_diff($workDays, range(1, 7))) {
            throw new RuleViolation('bad_work_days', 'Некоректні дні тижня');
        }
    }
}
