<?php

declare(strict_types=1);

namespace App\Shifts\Application;

use App\Identity\Contract\PersonInfo;
use App\Shared\Domain\CompanyTime;

/** One worker on one day: what the schedule says and what really happened. */
final readonly class RosterEntry
{
    public const string CAME = 'came';
    public const string ABSENT = 'absent';
    public const string WAITING = 'waiting';
    public const string MISSING = 'missing';

    public function __construct(public PersonInfo $person, public string $state)
    {
    }

    /** Minutes since the planned start, negative before it. */
    public function minutesLate(\DateTimeImmutable $now): int
    {
        $planned = CompanyTime::local($now)->modify((string) $this->person->workStart);

        return intdiv($now->getTimestamp() - $planned->getTimestamp(), 60);
    }
}
