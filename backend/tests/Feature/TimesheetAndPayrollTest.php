<?php

declare(strict_types=1);

namespace App\Tests\Feature;

use App\Tests\Support\ApiTestCase;
use App\Tests\Support\RecordingBot;

final class TimesheetAndPayrollTest extends ApiTestCase
{
    private const string ENTRY = '0e000000-0000-4000-8000-000000000001';
    private const string ENTRY_2 = '0e000000-0000-4000-8000-000000000002';

    public function testApprovedMonthIsClosedUntilOwnerReopensIt(): void
    {
        $this->work('2026-11-10', '08:00', '17:00');
        $correction = ['startedAt' => '2026-11-10T08:00:00+02:00', 'finishedAt' => '2026-11-10T18:00:00+02:00', 'reason' => 'працював довше'];

        $this->login('foreman');
        $this->sheet('submit');
        $this->assertError(409, 'month_not_over');

        $this->at('2026-12-01 09:00');
        $this->login('foreman');
        $this->sheet('submit');
        self::assertResponseStatusCodeSame(204);

        $this->login('owner');
        $this->sheet('approve');
        self::assertResponseStatusCodeSame(204);
        $this->admin('PUT', '/shifts/'.self::SHIFT, $correction);
        $this->assertError(409, 'month_closed');

        $this->sheet('reopen', ['reason' => ' ']);
        $this->assertError(422, 'invalid');
        $this->sheet('reopen', ['reason' => 'уточнити години']);
        self::assertResponseStatusCodeSame(204);
        $this->admin('PUT', '/shifts/'.self::SHIFT, $correction);
        self::assertResponseStatusCodeSame(204);

        $this->admin('GET', '/timesheets/2026-11/'.self::WORKER);
        self::assertSame(600, $this->json('shifts', 0, 'minutes'));
        self::assertSame('on_site', $this->json('shifts', 0, 'start', 'presence'));
        self::assertSame('manual', $this->json('shifts', 0, 'finish', 'presence'));
        $this->admin('GET', '/audit');
        self::assertSame(
            ['shift_corrected', 'timesheet_reopened', 'timesheet_approved', 'timesheet_submitted'],
            array_column((array) $this->json('entries'), 'action'),
        );
        self::assertSame('Робітник: 10.11.2026 08:00–17:00 → 10.11.2026 08:00–18:00. Причина: працював довше', $this->json('entries', 0, 'summary'));
    }

    public function testLateOfflineMarkIsRefusedInApprovedMonth(): void
    {
        $this->work('2026-11-10', '08:00', '17:00');
        $this->at('2026-12-01 09:00');
        $this->login('owner');
        $this->sheet('submit');
        $this->sheet('approve');

        $this->app(self::WORKER_TG, 'PUT', '/api/app/shifts/'.self::SHIFT_2.'/start', self::mark(markedAt: '2026-11-30 08:00'));

        $this->assertError(409, 'month_closed');
    }

    public function testOpenShiftBlocksSubmission(): void
    {
        $this->at('2026-11-30 20:00');
        $this->startShift();
        $this->at('2026-12-01 01:00');
        $this->login('foreman');

        $this->sheet('submit');

        $this->assertError(409, 'open_shift_in_month');
    }

    public function testForemanEntersMissedShiftOnce(): void
    {
        $this->login('foreman');
        $this->at('2026-11-12 09:00');
        $body = [
            'personId' => self::WORKER, 'siteId' => self::SITE, 'reason' => 'сів телефон',
            'startedAt' => '2026-11-11T08:00:00+02:00', 'finishedAt' => '2026-11-11T12:00:00+02:00',
        ];
        $this->admin('POST', '/shifts/'.self::SHIFT, $body);
        $this->admin('POST', '/shifts/'.self::SHIFT, $body);
        self::assertResponseStatusCodeSame(201);

        self::assertSame(1, self::scalar('SELECT count(*) FROM shifts_shift'));
        self::assertSame(1, self::scalar('SELECT count(*) FROM audit_log'));
    }

    /**
     * By hand: October 8 h * 200 = 1600, advance 1000, so November opens with 600.
     * November: 8 h * 200 + 4.5 h * 220 = 1600 + 990 = 2590. Advance 500, payout 3000. Closing 600 + 2590 - 3500 = -310.
     */
    public function testBalanceMatchesManualCalculation(): void
    {
        $this->login('owner');
        $this->rate(20_000, '2026-10-01');
        $this->rate(22_000, '2026-11-11');
        $this->work('2026-10-20', '08:00', '16:00', '0d000000-0000-4000-8000-000000000011');
        $this->work('2026-11-10', '08:00', '16:00', '0d000000-0000-4000-8000-000000000012');
        $this->work('2026-11-11', '08:00', '12:30', '0d000000-0000-4000-8000-000000000013');
        $this->at('2026-11-30 12:00');
        $this->login('owner');
        $this->issue('0e000000-0000-4000-8000-000000000011', 'advance', 100_000, '2026-10-25');
        $this->issue('0e000000-0000-4000-8000-000000000012', 'advance', 50_000, '2026-11-15');
        $this->issue('0e000000-0000-4000-8000-000000000013', 'payout', 300_000, '2026-11-20');

        $this->app(self::WORKER_TG, 'GET', '/api/app/balance?month=2026-11');

        self::assertSame(
            [60_000, 259_000, 50_000, 300_000, -31_000, 750, 22_000],
            array_map($this->json(...), ['opening', 'accrued', 'advances', 'payouts', 'closing', 'minutes', 'hourly']),
        );
    }

    public function testRepeatedAdvanceIsIssuedOnceAndWorkerIsTold(): void
    {
        $this->login('owner');
        $this->issue(self::ENTRY, 'advance', 150_050, '2026-11-10');
        $this->issue(self::ENTRY, 'advance', 150_050, '2026-11-10');
        self::assertResponseStatusCodeSame(204);
        self::deliverEvents();

        self::assertSame(1, self::scalar('SELECT count(*) FROM payroll_entry'));
        self::assertSame([[self::WORKER_TG, 'Аванс: 1 500,50 грн. Залишок видно в застосунку.']], self::service(RecordingBot::class)->sent);
    }

    public function testMistakeIsReversedNotDeleted(): void
    {
        $this->login('owner');
        $this->issue(self::ENTRY, 'advance', 100_000, '2026-11-10');
        $this->admin('POST', '/payroll/entries/'.self::ENTRY.'/reverse', ['id' => self::ENTRY_2, 'reason' => 'не та людина']);
        self::assertResponseStatusCodeSame(204);
        $this->admin('POST', '/payroll/entries/'.self::ENTRY.'/reverse', ['id' => self::SHIFT, 'reason' => 'ще раз']);
        $this->assertError(409, 'already_reversed');

        $this->admin('GET', '/payroll/2026-11');
        $row = array_search(self::WORKER, array_column((array) $this->json('rows'), 'personId'), true);
        self::assertIsInt($row);
        self::assertSame(0, $this->json('rows', $row, 'statement', 'advances'));
        self::assertCount(2, (array) $this->json('rows', $row, 'statement', 'entries'));
    }

    public function testApprovedMonthMoneyCannotChange(): void
    {
        $this->work('2026-11-10', '08:00', '17:00');
        $this->at('2026-12-02 09:00');
        $this->login('owner');
        $this->sheet('submit');
        $this->sheet('approve');

        $this->rate(30_000, '2026-11-30');
        $this->assertError(409, 'month_closed');
        $this->issue(self::ENTRY, 'advance', 10_000, '2026-11-30');
        $this->assertError(409, 'month_closed');
        $this->rate(30_000, '2026-12-01');
        self::assertResponseStatusCodeSame(204);
    }

    public function testExportIsARealSpreadsheet(): void
    {
        $this->work('2026-11-10', '08:00', '16:00');
        $this->login('owner');
        $this->rate(20_000, '2026-11-01');

        $this->client->request('GET', '/api/admin/payroll/2026-11/export');
        self::assertResponseIsSuccessful();
        $path = tempnam(sys_get_temp_dir(), 'test');
        file_put_contents($path, $this->client->getInternalResponse()->getContent());
        $reader = new \OpenSpout\Reader\XLSX\Reader();
        $reader->open($path);
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
        }
        $reader->close();
        unlink($path);

        self::assertCount(4, $rows);
        self::assertContains(['Робітник', 'Моноліт', 8, 200, 0, 1600, 0, 0, 1600], $rows);
        self::assertSame('Разом', $rows[3][0]);
    }

    /** @param array<string, mixed> $body */
    private function sheet(string $action, array $body = []): void
    {
        $this->admin('POST', '/timesheets/2026-11/'.self::WORKER."/$action", $body);
    }

    private function rate(int $hourly, string $from): void
    {
        $this->admin('PUT', '/payroll/rates/'.self::WORKER, ['hourly' => $hourly, 'effectiveFrom' => $from]);
    }

    private function issue(string $id, string $kind, int $amount, string $date): void
    {
        $this->admin('PUT', "/payroll/entries/$id", ['personId' => self::WORKER, 'kind' => $kind, 'amount' => $amount, 'date' => $date]);
    }
}
