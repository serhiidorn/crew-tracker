<?php

declare(strict_types=1);

namespace App\Absences\Application;

use App\Absences\Contract\AbsenceDecided;
use App\Identity\Contract\AuthenticatedPerson;
use App\Identity\Contract\PersonDirectory;
use App\Shared\Application\AuditLog;
use App\Shared\Application\EventPublisher;
use App\Shared\Application\Transaction;
use App\Shared\Domain\CompanyTime;
use App\Shared\Domain\NotFound;

final readonly class DecideAbsence
{
    public function __construct(
        private AbsenceRepository $absences,
        private PersonDirectory $people,
        private Transaction $transaction,
        private EventPublisher $events,
        private AuditLog $audit,
    ) {
    }

    public function handle(AuthenticatedPerson $actor, string $requestId, bool $approve, string $reason): void
    {
        $this->transaction->run(function () use ($actor, $requestId, $approve, $reason): void {
            $request = $this->absences->find($requestId) ?? throw new NotFound('absence_not_found', 'Заявку не знайдено');
            $person = $this->people->getVisibleTo($actor, $request->personId);

            $approve ? $request->approve() : $request->reject($reason);
            $this->absences->save($request);

            $this->audit->record($actor->personId(), 'absence_decided', \sprintf(
                '%s, вихідний %s: %s%s',
                $person->name,
                CompanyTime::show($request->from).($request->from === $request->to ? '' : ' – '.CompanyTime::show($request->to)),
                $approve ? 'погоджено' : 'відхилено',
                null === $request->decisionNote() ? '' : '. Причина: '.$request->decisionNote(),
            ));
            $this->events->publish(new AbsenceDecided(
                $request->id, $person->id, $request->from, $request->to, $approve, $request->decisionNote(),
            ));
        });
    }
}
