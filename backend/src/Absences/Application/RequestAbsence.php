<?php

declare(strict_types=1);

namespace App\Absences\Application;

use App\Absences\Contract\AbsenceRequested;
use App\Absences\Domain\AbsenceRequest;
use App\Shared\Application\EventPublisher;
use App\Shared\Application\Transaction;
use App\Shared\Domain\CompanyTime;
use App\Shared\Domain\NotFound;
use App\Shared\Domain\RuleViolation;
use Psr\Clock\ClockInterface;

final readonly class RequestAbsence
{
    public function __construct(
        private AbsenceRepository $absences,
        private Transaction $transaction,
        private EventPublisher $events,
        private ClockInterface $clock,
    ) {
    }

    public function file(string $personId, string $requestId, string $from, string $to, string $comment): void
    {
        $this->transaction->run(function () use ($personId, $requestId, $from, $to, $comment): void {
            $this->absences->lockPerson($personId);
            if (null !== $this->absences->find($requestId)) {
                return;
            }
            $request = AbsenceRequest::file($requestId, $personId, $from, $to, $comment, CompanyTime::date($this->clock->now()));
            if ($this->absences->overlaps($request)) {
                throw new RuleViolation('absence_overlaps', 'На ці дні вже є заявка');
            }
            $this->absences->save($request);
            $this->events->publish(new AbsenceRequested($requestId, $personId, $from, $to));
        });
    }

    public function cancel(string $personId, string $requestId): void
    {
        $this->transaction->run(function () use ($personId, $requestId): void {
            $request = $this->absences->find($requestId);
            if (null === $request || $request->personId !== $personId) {
                throw new NotFound('absence_not_found', 'Заявку не знайдено');
            }
            $request->cancel();
            $this->absences->save($request);
        });
    }
}
