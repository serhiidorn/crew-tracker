<?php

declare(strict_types=1);

namespace App\Tests\Feature;

use App\Tests\Support\ApiTestCase;
use App\Tests\Support\RecordingBot;
use PHPUnit\Framework\Attributes\TestWith;

final class ShiftApiTest extends ApiTestCase
{
    #[TestWith([0, 'on_site'])]
    #[TestWith([95, 'uncertain'])]
    #[TestWith([500, 'off_site'])]
    public function testServerDecidesWhereTheWorkerIs(int $metersAway, string $presence): void
    {
        $this->startShift(metersAway: $metersAway);

        self::assertResponseIsSuccessful();
        self::assertSame($presence, $this->json('shift', 'start', 'presence'));
        self::assertSame($metersAway, $this->json('shift', 'start', 'distanceMeters'));
    }

    public function testRepeatedRequestsChangeNothing(): void
    {
        $mark = self::mark();
        $this->app(self::WORKER_TG, 'PUT', '/api/app/shifts/'.self::SHIFT.'/start', $mark);
        $this->app(self::WORKER_TG, 'PUT', '/api/app/shifts/'.self::SHIFT.'/start', $mark);
        self::assertResponseIsSuccessful();

        $this->at('2026-11-10 17:00');
        $finish = self::mark();
        $this->app(self::WORKER_TG, 'PUT', '/api/app/shifts/'.self::SHIFT.'/finish', $finish);
        $this->at('2026-11-10 17:01');
        $this->app(self::WORKER_TG, 'PUT', '/api/app/shifts/'.self::SHIFT.'/finish', [...$finish, 'sentAt' => '2026-11-10T17:01:00+02:00']);
        self::assertResponseIsSuccessful();

        self::assertSame(1, self::scalar('SELECT count(*) FROM shifts_shift'));
        self::assertSame(2, self::scalar('SELECT count(*) FROM messenger_messages'));
        self::assertSame('2026-11-10 15:00:00', self::scalar('SELECT finished_at FROM shifts_shift'));
    }

    public function testSecondShiftIsRejectedWhileOneIsOpen(): void
    {
        $this->startShift();
        $this->startShift(shiftId: self::SHIFT_2);

        $this->assertError(409, 'shift_already_open');
    }

    public function testOfflineMarkKeepsTapTime(): void
    {
        $this->at('2026-11-10 11:30');
        $this->app(self::WORKER_TG, 'PUT', '/api/app/shifts/'.self::SHIFT.'/start', self::mark(markedAt: '2026-11-10 08:00'));

        self::assertResponseIsSuccessful();
        self::assertSame('2026-11-10T06:00:00+00:00', $this->json('shift', 'startedAt'));
        self::assertTrue($this->json('shift', 'start', 'deferred'));
        self::assertFalse($this->json('shift', 'start', 'clockSuspect'));
    }

    public function testOfflineShiftCannotOverlapAnother(): void
    {
        $this->work('2026-11-10', '08:00', '12:00');
        $this->at('2026-11-10 13:00');

        $this->app(self::WORKER_TG, 'PUT', '/api/app/shifts/'.self::SHIFT_2.'/start', self::mark(markedAt: '2026-11-10 11:00'));

        $this->assertError(409, 'shift_overlaps');
    }

    public function testForeignShiftDoesNotExist(): void
    {
        $this->startShift();

        $this->finishShift(self::OTHER_WORKER_TG);
        $this->assertError(404, 'shift_not_found');
        $this->startShift(self::OTHER_WORKER_TG);
        $this->assertError(404, 'shift_not_found');
    }

    public function testOffSiteMarkAlertsSupervisorsOnceEvenIfDeliveredTwice(): void
    {
        $this->startShift(metersAway: 500);
        self::deliverEvents(times: 2);

        self::assertEqualsCanonicalizing([self::OWNER_TG, self::FOREMAN_TG], self::notifiedChats());
        self::assertStringContainsString('500 м', self::service(RecordingBot::class)->sent[0][1]);
    }

    public function testFailedMessageIsNotMarkedAsSent(): void
    {
        $this->startShift(metersAway: 500);
        self::service(RecordingBot::class)->broken = true;
        try {
            self::deliverEvents();
            self::fail('The worker must see the failure and retry');
        } catch (\Throwable) {
            self::assertSame(0, self::scalar('SELECT count(*) FROM notifications_sent'));
        }
    }

    public function testRejectsGarbage(): void
    {
        $this->app(self::WORKER_TG, 'PUT', '/api/app/shifts/'.self::SHIFT.'/start', [...self::mark(), 'latitude' => 500]);

        $this->assertError(422, 'invalid');
        self::assertIsString($this->json('error', 'fields', 'latitude'));
    }
}
