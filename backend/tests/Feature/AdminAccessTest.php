<?php

declare(strict_types=1);

namespace App\Tests\Feature;

use App\Tests\Support\ApiTestCase;
use PHPUnit\Framework\Attributes\TestWith;

final class AdminAccessTest extends ApiTestCase
{
    public function testAnonymousSeesNothing(): void
    {
        foreach (['/me', '/overview', '/map', '/people', '/timesheets/2026-11', '/payroll/2026-11', '/audit', '/absences', '/sites'] as $path) {
            $this->admin('GET', $path);
            $this->assertError(401, 'unauthorized');
        }
    }

    public function testWrongPasswordAndThrottling(): void
    {
        for ($i = 0; $i < 5; ++$i) {
            $this->login('owner', 'wrong');
            $this->assertError(401, 'bad_credentials');
        }
        $this->login('owner', 'wrong');
        $this->assertError(429, 'too_many_requests');
    }

    public function testForemanSeesOnlyOwnCrew(): void
    {
        $this->startShift();
        $this->startShift(self::OTHER_WORKER_TG, self::SHIFT_2);

        $this->login('foreman');
        $this->admin('GET', '/map');
        self::assertSame([self::WORKER], array_column((array) $this->json('people'), 'personId'));
        $this->admin('GET', '/timesheets/2026-11');
        self::assertSame([self::WORKER], array_column((array) $this->json('rows'), 'personId'));
        $this->admin('GET', '/timesheets/2026-11/'.self::OTHER_WORKER);
        $this->assertError(404, 'person_not_found');
        $this->admin('PUT', '/shifts/'.self::SHIFT_2, [
            'startedAt' => '2026-11-10T05:00:00Z', 'finishedAt' => '2026-11-10T06:00:00Z', 'reason' => 'x',
        ]);
        $this->assertError(404, 'person_not_found');

        $this->login('owner');
        $this->admin('GET', '/map');
        self::assertCount(2, (array) $this->json('people'));
    }

    public function testOverviewShowsTodayOfVisiblePeople(): void
    {
        $this->startShift(metersAway: 500);
        $this->at('2026-11-10 08:45');

        $this->login('foreman');
        $this->admin('GET', '/overview');
        self::assertSame(1, $this->json('onShift'));
        self::assertSame(['came'], array_column((array) $this->json('roster'), 'state'));
        self::assertSame('off_site', $this->json('attention', 0, 'problem'));

        $this->login('owner');
        $this->admin('GET', '/overview');
        self::assertEqualsCanonicalizing(['came', 'missing'], array_column((array) $this->json('roster'), 'state'));
        self::assertCount(28, (array) $this->json('days'));
    }

    /** @param array<string, mixed> $body */
    #[TestWith(['GET', '/payroll/2026-11'])]
    #[TestWith(['GET', '/payroll/2026-11/export'])]
    #[TestWith(['GET', '/audit'])]
    #[TestWith(['POST', '/timesheets/2026-11/'.self::WORKER.'/approve'])]
    #[TestWith(['POST', '/timesheets/2026-11/'.self::WORKER.'/reopen', ['reason' => 'x']])]
    #[TestWith(['POST', '/people/'.self::WORKER.'/invitation'])]
    #[TestWith(['PUT', '/people/'.self::FOREMAN, ['name' => 'x', 'role' => 'owner']])]
    #[TestWith(['PUT', '/payroll/rates/'.self::WORKER, ['hourly' => 10000, 'effectiveFrom' => '2026-11-01']])]
    public function testForemanCannotDoOwnersWork(string $method, string $path, array $body = []): void
    {
        $this->login('foreman');
        $this->admin($method, $path, $body);

        $this->assertError(403, 'forbidden');
    }

    public function testMiniAppSignatureDoesNotOpenAdminPanel(): void
    {
        $this->app(self::OWNER_TG, 'GET', '/api/admin/payroll/2026-11');

        $this->assertError(401, 'unauthorized');
    }

    public function testChangedRoleEndsTheSession(): void
    {
        $this->login('foreman');
        $this->admin('GET', '/me');
        self::assertResponseIsSuccessful();

        self::service(\App\Identity\Application\PersonRepository::class)->save(
            new \App\Identity\Domain\Person(self::FOREMAN, 'Виконроб', \App\Identity\Domain\Role::Worker, self::CREW_A),
        );
        $this->admin('GET', '/me');

        $this->assertError(401, 'unauthorized');
    }
}
