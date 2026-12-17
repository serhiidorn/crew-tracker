<?php

declare(strict_types=1);

namespace App\Tests\Feature;

use App\Tests\Support\ApiTestCase;
use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use Doctrine\DBAL\Connection;

/** Real processes against a committed database: the only honest way to check a race. */
#[SkipDatabaseRollback]
final class ConcurrentStartTest extends ApiTestCase
{
    private const int PROCESSES = 8;

    protected function setUp(): void
    {
        parent::setUp();
    }

    protected function createCompany(): void
    {
        self::cleanUp();
        parent::createCompany();
    }

    protected function tearDown(): void
    {
        self::cleanUp();
        parent::tearDown();
    }

    public function testParallelTapsOpenOneShift(): void
    {
        $results = self::race(static fn (int $i): string => \sprintf('0d000000-0000-4000-8000-0000000001%02d', $i));

        self::assertSame(['ok' => 1, 'shift_already_open' => self::PROCESSES - 1], $results);
        self::assertSame(1, self::scalar('SELECT count(*) FROM shifts_shift'));
    }

    public function testParallelCopiesOfOneRequestAllSucceed(): void
    {
        $results = self::race(static fn (): string => self::SHIFT);

        self::assertSame(['ok' => self::PROCESSES], $results);
        self::assertSame(1, self::scalar('SELECT count(*) FROM shifts_shift'));
        self::assertSame(1, self::scalar('SELECT count(*) FROM messenger_messages'));
    }

    public function testDatabaseItselfForbidsTwoOpenShifts(): void
    {
        $insert = static fn (string $id): int|string => self::service(Connection::class)->executeStatement(
            "INSERT INTO shifts_shift (id, person_id, site_id, started_at, start_mark) VALUES (?, ?, ?, '2026-11-10 06:00', '{}')",
            [$id, self::WORKER, self::SITE],
        );
        $insert(self::SHIFT);

        $this->expectExceptionMessageMatches('/shifts_no_overlap/');
        $insert(self::SHIFT_2);
    }

    /**
     * @param \Closure(int): string $shiftId
     *
     * @return array<string, int> answers and how many times each was given
     */
    private static function race(\Closure $shiftId): array
    {
        // Everyone waits for the same moment, so the requests really meet.
        $startAt = (string) (microtime(true) + 1.5);
        $processes = [];
        for ($i = 0; $i < self::PROCESSES; ++$i) {
            $process = proc_open(
                [\PHP_BINARY, __DIR__.'/../Support/start_shift.php', self::WORKER, $shiftId($i), self::SITE, $startAt],
                [1 => ['pipe', 'w']],
                $pipes,
            );
            self::assertIsResource($process);
            $processes[] = [$process, $pipes[1]];
        }

        $results = [];
        foreach ($processes as [$process, $pipe]) {
            $answer = trim((string) stream_get_contents($pipe));
            proc_close($process);
            $results[$answer] = ($results[$answer] ?? 0) + 1;
        }
        ksort($results);

        return $results;
    }

    private static function cleanUp(): void
    {
        self::service(Connection::class)->executeStatement(
            'TRUNCATE shifts_shift, shifts_photo, sites_site, identity_invitation, identity_person, identity_crew, messenger_messages',
        );
    }
}
