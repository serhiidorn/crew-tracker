<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\Domain\Role;
use App\Shared\Infrastructure\Row;
use Doctrine\DBAL\Connection;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/** @implements UserProviderInterface<SecurityUser> */
final readonly class AdminUserProvider implements UserProviderInterface
{
    public function __construct(private Connection $connection)
    {
    }

    public function loadUserByIdentifier(string $identifier): SecurityUser
    {
        $login = strtolower(trim($identifier));
        $values = $this->connection->fetchAssociative(
            "SELECT * FROM identity_person WHERE login = ? AND active AND role IN ('foreman', 'owner') AND password_hash IS NOT NULL",
            [$login],
        );
        if (false === $values || '' === $login) {
            throw new UserNotFoundException();
        }
        $row = new Row($values);

        return new SecurityUser(
            $login, $row->string('id'), Role::from($row->string('role')), $row->stringOrNull('crew_id'), $row->string('password_hash'),
        );
    }

    public function refreshUser(UserInterface $user): SecurityUser
    {
        return $this->loadUserByIdentifier($user->getUserIdentifier());
    }

    public function supportsClass(string $class): bool
    {
        return SecurityUser::class === $class;
    }
}
