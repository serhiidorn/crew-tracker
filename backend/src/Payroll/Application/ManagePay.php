<?php

declare(strict_types=1);

namespace App\Payroll\Application;

use App\Identity\Contract\PersonDirectory;
use App\Payroll\Contract\MoneyIssued;
use App\Payroll\Domain\EntryKind;
use App\Payroll\Domain\LedgerEntry;
use App\Payroll\Domain\Rate;
use App\Shared\Application\AuditLog;
use App\Shared\Application\EventPublisher;
use App\Shared\Application\Transaction;
use App\Shared\Domain\CompanyTime;
use App\Shared\Domain\Money;
use App\Shared\Domain\NotFound;
use App\Shared\Domain\RuleViolation;
use App\Shifts\Contract\WorkedTime;
use Psr\Clock\ClockInterface;

/** Rates, advances and payouts. Nothing here may change the totals of an approved month. */
final readonly class ManagePay
{
    public function __construct(
        private PayrollRepository $payroll,
        private PersonDirectory $people,
        private WorkedTime $time,
        private Transaction $transaction,
        private EventPublisher $events,
        private AuditLog $audit,
        private ClockInterface $clock,
    ) {
    }

    public function setRate(string $actorId, string $personId, string $effectiveFrom, int $hourlyKopecks): void
    {
        $person = $this->people->get($personId);
        $rate = new Rate($effectiveFrom, new Money($hourlyKopecks));
        $this->assertMonthOpen($personId, $effectiveFrom);

        $this->transaction->run(function () use ($actorId, $person, $rate): void {
            $this->payroll->saveRate($person->id, $rate);
            $this->audit->record($actorId, 'rate_set', \sprintf(
                '%s: ставка %s/год з %s', $person->name, self::uah($rate->hourly), CompanyTime::show($rate->effectiveFrom),
            ));
        });
    }

    public function issue(string $actorId, string $entryId, string $personId, string $kind, int $amountKopecks, string $date, string $comment): void
    {
        $person = $this->people->get($personId);
        $entry = new LedgerEntry($entryId, $personId, EntryKind::from($kind), new Money($amountKopecks), $date, trim($comment));
        if ($date > CompanyTime::date($this->clock->now())) {
            throw new RuleViolation('date_in_future', 'Дата не може бути в майбутньому');
        }
        $this->assertMonthOpen($personId, $date);

        $this->transaction->run(function () use ($actorId, $person, $entry): void {
            if (!$this->payroll->addEntry($entry)) {
                return;
            }
            $this->audit->record($actorId, 'money_issued', \sprintf(
                '%s: %s %s', $person->name, EntryKind::Advance === $entry->kind ? 'аванс' : 'виплата', self::uah($entry->amount),
            ));
            $this->events->publish(new MoneyIssued($entry->id, $person->id, $entry->kind->value, $entry->amount->kopecks));
        });
    }

    public function reverse(string $actorId, string $reversalId, string $entryId, string $reason): void
    {
        $this->transaction->run(function () use ($actorId, $reversalId, $entryId, $reason): void {
            $entry = $this->payroll->findEntry($entryId) ?? throw new NotFound('entry_not_found', 'Запис не знайдено');
            if (null !== $this->payroll->findEntry($reversalId)) {
                return;
            }
            if ($this->payroll->isReversed($entryId)) {
                throw new RuleViolation('already_reversed', 'Цей запис уже скасовано');
            }
            $reversal = $entry->reverse($reversalId, CompanyTime::date($this->clock->now()), $reason);
            $this->payroll->addEntry($reversal);
            $this->audit->record($actorId, 'money_reversed', \sprintf(
                '%s: скасовано %s від %s. Причина: %s',
                $this->people->get($entry->personId)->name, self::uah($entry->amount), CompanyTime::show($entry->date), $reversal->comment,
            ));
        });
    }

    private function assertMonthOpen(string $personId, string $date): void
    {
        if (substr($date, 0, 7) <= (string) $this->time->lastApprovedMonth($personId)) {
            throw new RuleViolation('month_closed', 'Цей місяць уже затверджено, оберіть пізнішу дату');
        }
    }

    private static function uah(Money $money): string
    {
        return number_format($money->kopecks / 100, 2, ',', ' ').' грн';
    }
}
