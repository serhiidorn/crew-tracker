<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure;

use App\Identity\Application\PersonRepository;
use App\Identity\Contract\AuthenticatedPerson;
use App\Identity\Contract\PersonDirectory;
use App\Identity\Contract\PersonInfo;
use App\Identity\Domain\Crew;
use App\Identity\Domain\Invitation;
use App\Identity\Domain\Person;
use App\Identity\Domain\Role;
use App\Shared\Domain\NotFound;
use App\Shared\Domain\RuleViolation;
use App\Shared\Infrastructure\Row;
use Doctrine\DBAL\Connection;

final readonly class DbalPeople implements PersonRepository, PersonDirectory
{
    private const string INFO = <<<'SQL'
        SELECT p.*, c.name AS crew_name, c.work_start, c.work_days
        FROM identity_person p LEFT JOIN identity_crew c ON c.id = p.crew_id
        SQL;

    public function __construct(private Connection $connection)
    {
    }

    public function find(string $personId): ?Person
    {
        return $this->fetchPerson('id = ?', $personId);
    }

    public function findByTelegramId(int $telegramId): ?Person
    {
        return $this->fetchPerson('telegram_id = ?', $telegramId);
    }

    public function save(Person $person): void
    {
        $this->connection->executeStatement(
            <<<'SQL'
                INSERT INTO identity_person (id, name, role, crew_id, telegram_id, active) VALUES (?, ?, ?, ?, ?, ?)
                ON CONFLICT (id) DO UPDATE SET
                    name = EXCLUDED.name, role = EXCLUDED.role, crew_id = EXCLUDED.crew_id,
                    telegram_id = EXCLUDED.telegram_id, active = EXCLUDED.active
                SQL,
            [$person->id, $person->name(), $person->role()->value, $person->crewId(), $person->telegramId(), $person->isActive() ? 'true' : 'false'],
        );
    }

    public function saveCredentials(string $personId, string $login, ?string $passwordHash): void
    {
        if (false !== $this->connection->fetchOne('SELECT 1 FROM identity_person WHERE login = ? AND id <> ?', [$login, $personId])) {
            throw new RuleViolation('login_taken', 'Такий логін уже є');
        }
        $this->connection->executeStatement(
            'UPDATE identity_person SET login = ?, password_hash = COALESCE(?, password_hash) WHERE id = ?',
            [$login, $passwordHash, $personId],
        );
    }

    public function crews(): array
    {
        return array_map(static function (array $values): Crew {
            $row = new Row($values);

            return new Crew($row->string('id'), $row->string('name'), $row->string('work_start'), self::days($row->string('work_days')));
        }, $this->connection->fetchAllAssociative('SELECT * FROM identity_crew ORDER BY name COLLATE "uk-x-icu"'));
    }

    public function saveCrew(Crew $crew): void
    {
        $this->connection->executeStatement(
            <<<'SQL'
                INSERT INTO identity_crew (id, name, work_start, work_days) VALUES (?, ?, ?, ?)
                ON CONFLICT (id) DO UPDATE SET name = EXCLUDED.name, work_start = EXCLUDED.work_start, work_days = EXCLUDED.work_days
                SQL,
            [$crew->id, $crew->name, $crew->workStart, implode(',', $crew->workDays)],
        );
    }

    public function findInvitation(string $codeHash): ?Invitation
    {
        $values = $this->connection->fetchAssociative('SELECT * FROM identity_invitation WHERE code_hash = ? FOR UPDATE', [$codeHash]);
        if (false === $values) {
            return null;
        }
        $row = new Row($values);

        return new Invitation($codeHash, $row->string('person_id'), $row->time('expires_at'), $row->timeOrNull('used_at'));
    }

    public function saveInvitation(Invitation $invitation): void
    {
        $this->connection->executeStatement(
            <<<'SQL'
                INSERT INTO identity_invitation (code_hash, person_id, expires_at, used_at) VALUES (?, ?, ?, ?)
                ON CONFLICT (code_hash) DO UPDATE SET used_at = EXCLUDED.used_at
                SQL,
            [
                $invitation->codeHash,
                $invitation->personId,
                Row::sqlTime($invitation->expiresAt),
                null === $invitation->usedAt() ? null : Row::sqlTime($invitation->usedAt()),
            ],
        );
    }

    public function dropUnusedInvitations(string $personId): void
    {
        $this->connection->executeStatement('DELETE FROM identity_invitation WHERE person_id = ? AND used_at IS NULL', [$personId]);
    }

    public function get(string $personId): PersonInfo
    {
        $row = $this->connection->fetchAssociative(self::INFO.' WHERE p.id = ?', [$personId]);

        return false === $row ? throw self::notFound() : self::info($row);
    }

    public function getVisibleTo(AuthenticatedPerson $viewer, string $personId): PersonInfo
    {
        $person = $this->get($personId);
        $crewId = $viewer->visibleCrewId();

        return null === $crewId || $crewId === $person->crewId ? $person : throw self::notFound();
    }

    public function all(?string $crewId = null): array
    {
        $rows = $this->connection->fetchAllAssociative(
            self::INFO.' WHERE CAST(:crew AS uuid) IS NULL OR p.crew_id = :crew ORDER BY p.name COLLATE "uk-x-icu"',
            ['crew' => $crewId],
        );
        $people = [];
        foreach ($rows as $row) {
            $person = self::info($row);
            $people[$person->id] = $person;
        }

        return $people;
    }

    public function supervisorsOf(string $personId): array
    {
        $rows = $this->connection->fetchAllAssociative(
            self::INFO.<<<'SQL'
                 WHERE p.active AND p.id <> :person AND (
                    p.role = 'owner'
                    OR (p.role = 'foreman' AND p.crew_id = (SELECT crew_id FROM identity_person WHERE id = :person))
                )
                SQL,
            ['person' => $personId],
        );

        return array_map(self::info(...), $rows);
    }

    private function fetchPerson(string $where, string|int $value): ?Person
    {
        $values = $this->connection->fetchAssociative("SELECT * FROM identity_person WHERE $where", [$value]);
        if (false === $values) {
            return null;
        }
        $row = new Row($values);

        return new Person(
            $row->string('id'),
            $row->string('name'),
            Role::from($row->string('role')),
            $row->stringOrNull('crew_id'),
            $row->intOrNull('telegram_id'),
            $row->bool('active'),
        );
    }

    /** @param array<string, mixed> $values */
    private static function info(array $values): PersonInfo
    {
        $row = new Row($values);

        return new PersonInfo(
            $row->string('id'),
            $row->string('name'),
            $row->string('role'),
            $row->stringOrNull('crew_id'),
            $row->stringOrNull('crew_name'),
            $row->bool('active'),
            $row->stringOrNull('work_start'),
            self::days($row->stringOrNull('work_days') ?? ''),
            $row->intOrNull('telegram_id'),
        );
    }

    /** @return list<int> */
    private static function days(string $csv): array
    {
        return '' === $csv ? [] : array_map(intval(...), explode(',', $csv));
    }

    private static function notFound(): NotFound
    {
        return new NotFound('person_not_found', 'Людину не знайдено');
    }
}
