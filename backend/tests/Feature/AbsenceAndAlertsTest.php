<?php

declare(strict_types=1);

namespace App\Tests\Feature;

use App\Shifts\Application\DetectProblems;
use App\Shifts\Application\LocationRetention;
use App\Tests\Support\ApiTestCase;

final class AbsenceAndAlertsTest extends ApiTestCase
{
    private const string REQUEST = '0f000000-0000-4000-8000-000000000001';

    public function testApprovedDayOffSilencesMissingAlert(): void
    {
        $this->app(self::WORKER_TG, 'PUT', '/api/app/absences/'.self::REQUEST, ['from' => '2026-11-11', 'to' => '2026-11-11']);
        self::assertResponseStatusCodeSame(204);
        $this->login('foreman');
        $this->admin('POST', '/absences/'.self::REQUEST.'/decision', ['approve' => true]);
        self::assertResponseStatusCodeSame(204);
        $this->admin('POST', '/absences/'.self::REQUEST.'/decision', ['approve' => false, 'reason' => 'x']);
        $this->assertError(409, 'absence_already_decided');

        $this->at('2026-11-11 08:30');
        $this->detectTwice();

        self::assertSame(["missing:{$this->key(self::OTHER_WORKER)}"], $this->alerts());
    }

    public function testMissingAlertComesOnceAndOnlyOnWorkingTime(): void
    {
        $this->at('2026-11-10 08:29');
        $this->detectTwice();
        $this->at('2026-11-14 09:00'); // Saturday
        $this->detectTwice();
        self::assertSame([], $this->alerts());

        $this->at('2026-11-10 08:31');
        $this->startShift();
        $this->detectTwice();
        self::deliverEvents();

        self::assertSame(["missing:{$this->key(self::OTHER_WORKER, '2026-11-10')}"], $this->alerts());
        self::assertSame([self::OWNER_TG], self::notifiedChats());
    }

    public function testForgottenShiftIsReportedToEveryoneInvolved(): void
    {
        $this->startShift();
        $this->at('2026-11-10 22:01');
        $this->detectTwice();
        self::deliverEvents();

        self::assertEqualsCanonicalizing([self::OWNER_TG, self::FOREMAN_TG, self::WORKER_TG], self::notifiedChats());
    }

    public function testOverlappingRequestIsRefused(): void
    {
        $this->app(self::WORKER_TG, 'PUT', '/api/app/absences/'.self::REQUEST, ['from' => '2026-11-11', 'to' => '2026-11-13']);
        $this->app(self::WORKER_TG, 'PUT', '/api/app/absences/0f000000-0000-4000-8000-000000000002', ['from' => '2026-11-13', 'to' => '2026-11-14']);

        $this->assertError(409, 'absence_overlaps');
    }

    public function testForemanCannotDecideForAnotherCrew(): void
    {
        $this->app(self::OTHER_WORKER_TG, 'PUT', '/api/app/absences/'.self::REQUEST, ['from' => '2026-11-11', 'to' => '2026-11-11']);
        $this->login('foreman');
        $this->admin('POST', '/absences/'.self::REQUEST.'/decision', ['approve' => true]);

        $this->assertError(404, 'person_not_found');
    }

    public function testOldCoordinatesAreErasedButTheDecisionStays(): void
    {
        $this->work('2026-11-10', '08:00', '17:00');

        self::assertSame(2, self::service(LocationRetention::class)->eraseBefore(new \DateTimeImmutable('2026-11-11')));

        $this->login('owner');
        $this->admin('GET', '/timesheets/2026-11/'.self::WORKER);
        self::assertNull($this->json('shifts', 0, 'start', 'latitude'));
        self::assertSame('on_site', $this->json('shifts', 0, 'start', 'presence'));
        self::assertSame(0, $this->json('shifts', 0, 'start', 'distanceMeters'));
    }

    private function detectTwice(): void
    {
        self::service(DetectProblems::class)->run();
        self::service(DetectProblems::class)->run();
    }

    /** @return list<mixed> */
    private function alerts(): array
    {
        return self::service(\Doctrine\DBAL\Connection::class)->fetchFirstColumn("SELECT kind || ':' || subject FROM shifts_alert ORDER BY 1");
    }

    private function key(string $personId, string $date = '2026-11-11'): string
    {
        return "$personId:$date";
    }
}
