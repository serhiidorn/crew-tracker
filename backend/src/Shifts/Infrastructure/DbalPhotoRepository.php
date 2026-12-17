<?php

declare(strict_types=1);

namespace App\Shifts\Infrastructure;

use App\Shared\Infrastructure\Row;
use App\Shifts\Application\PhotoRepository;
use Doctrine\DBAL\Connection;

final readonly class DbalPhotoRepository implements PhotoRepository
{
    public function __construct(private Connection $connection)
    {
    }

    public function count(string $shiftId): int
    {
        return new Row((array) $this->connection->fetchAssociative('SELECT count(*) AS n FROM shifts_photo WHERE shift_id = ?', [$shiftId]))->int('n');
    }

    public function add(string $photoId, string $shiftId, \DateTimeImmutable $takenAt): bool
    {
        return 1 === $this->connection->executeStatement(
            'INSERT INTO shifts_photo (id, shift_id, taken_at) VALUES (?, ?, ?) ON CONFLICT DO NOTHING',
            [$photoId, $shiftId, Row::sqlTime($takenAt)],
        );
    }

    public function ownerOf(string $photoId): ?string
    {
        $id = $this->connection->fetchOne('SELECT s.person_id FROM shifts_photo p JOIN shifts_shift s ON s.id = p.shift_id WHERE p.id = ?', [$photoId]);

        return \is_string($id) ? $id : null;
    }
}
