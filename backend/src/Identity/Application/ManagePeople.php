<?php

declare(strict_types=1);

namespace App\Identity\Application;

use App\Identity\Domain\Crew;
use App\Identity\Domain\Invitation;
use App\Identity\Domain\Person;
use App\Identity\Domain\Role;
use App\Shared\Application\AuditLog;
use App\Shared\Application\Transaction;
use App\Shared\Domain\NotFound;
use App\Shared\Domain\RuleViolation;
use Psr\Clock\ClockInterface;

final readonly class ManagePeople
{
    public function __construct(
        private PersonRepository $people,
        private PasswordHasher $passwords,
        private Transaction $transaction,
        private AuditLog $audit,
        private ClockInterface $clock,
    ) {
    }

    public function savePerson(
        string $actorId,
        string $id,
        string $name,
        string $role,
        ?string $crewId,
        bool $active,
        ?string $login = null,
        #[\SensitiveParameter] ?string $password = null,
    ): void {
        $role = Role::from($role);
        if ($actorId === $id && (Role::Owner !== $role || !$active)) {
            throw new RuleViolation('cannot_demote_self', 'Не можна забрати доступ у самого себе');
        }

        $this->transaction->run(function () use ($actorId, $id, $name, $role, $crewId, $active, $login, $password): void {
            $person = $this->people->find($id);
            if (null === $person) {
                $person = new Person($id, $name, $role, $crewId, active: $active);
            } else {
                $person->update($name, $role, $crewId, $active);
            }
            $this->people->save($person);
            if (Role::Worker !== $role && null !== $login && '' !== trim($login)) {
                $hash = null === $password || '' === $password ? null : $this->passwords->hash($password);
                $this->people->saveCredentials($id, strtolower(trim($login)), $hash);
            }

            $roles = ['worker' => 'робітник', 'foreman' => 'виконроб', 'owner' => 'власник'];
            $this->audit->record($actorId, 'person_saved', \sprintf(
                '%s: %s, %s', $person->name(), $roles[$role->value], $active ? 'працює' : 'доступ вимкнено',
            ));
        });
    }

    /** @param list<int> $workDays */
    public function saveCrew(string $actorId, string $id, string $name, string $workStart, array $workDays): void
    {
        $crew = new Crew($id, trim($name), $workStart, $workDays);

        $this->transaction->run(function () use ($actorId, $crew): void {
            $this->people->saveCrew($crew);
            $this->audit->record($actorId, 'crew_saved', "Бригада «{$crew->name}»: початок о {$crew->workStart}");
        });
    }

    /** @return string the code; it is shown once and only its hash is stored */
    public function invite(string $actorId, string $personId): string
    {
        return $this->transaction->run(function () use ($actorId, $personId): string {
            $person = $this->people->find($personId) ?? throw new NotFound('person_not_found', 'Людину не знайдено');
            if (!$person->isActive()) {
                throw new RuleViolation('person_inactive', 'Спочатку увімкніть доступ');
            }
            $code = InvitationCode::generate();
            $this->people->dropUnusedInvitations($personId);
            $this->people->saveInvitation(Invitation::issue(InvitationCode::hash($code), $personId, $this->clock->now()));
            $this->audit->record($actorId, 'person_invited', "Запрошення для {$person->name()}");

            return $code;
        });
    }
}
