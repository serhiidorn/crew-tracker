<?php

declare(strict_types=1);

namespace App\Payroll\Application;

use App\Payroll\Domain\Balance;
use App\Payroll\Domain\EntryKind;
use App\Payroll\Domain\LedgerEntry;
use App\Shared\Domain\CompanyTime;
use App\Shared\Domain\Money;
use App\Shared\Domain\Month;
use App\Shifts\Contract\WorkedShift;
use App\Shifts\Contract\WorkedTime;
use Psr\Clock\ClockInterface;

final readonly class StatementBuilder
{
    public function __construct(private PayrollRepository $payroll, private WorkedTime $time, private ClockInterface $clock)
    {
    }

    public function forPerson(string $personId, Month $month): Statement
    {
        return $this->build($personId, $month, $this->time->finishedBefore($month->end(), $personId));
    }

    /** @return array<string, Statement> keyed by person id */
    public function forEveryone(Month $month): array
    {
        $byPerson = [];
        foreach ($this->time->finishedBefore($month->end()) as $shift) {
            $byPerson[$shift->personId][] = $shift;
        }

        return array_map(fn (array $shifts): Statement => $this->build($shifts[0]->personId, $month, $shifts), $byPerson);
    }

    /** @param list<WorkedShift> $shifts */
    private function build(string $personId, Month $month, array $shifts): Statement
    {
        $rates = $this->payroll->rates($personId);
        $firstDay = "$month-01";
        $opening = $accrued = $advances = $payouts = Money::zero();
        $minutes = 0;

        foreach ($shifts as $shift) {
            $pay = $rates->payFor($shift->date, $shift->minutes);
            if ($shift->date < $firstDay) {
                $opening = $opening->plus($pay);
            } else {
                $accrued = $accrued->plus($pay);
                $minutes += $shift->minutes;
            }
        }

        $entries = $this->payroll->entries($personId, CompanyTime::date($month->end()));
        $inMonth = [];
        foreach ($entries as $entry) {
            if ($entry->date < $firstDay) {
                $opening = $opening->minus($entry->amount);
                continue;
            }
            $inMonth[] = $entry;
            if (EntryKind::Advance === $entry->kind) {
                $advances = $advances->plus($entry->amount);
            } else {
                $payouts = $payouts->plus($entry->amount);
            }
        }

        $balance = new Balance($opening, $accrued, $advances, $payouts);
        $today = CompanyTime::date($this->clock->now());
        $lastDay = CompanyTime::date($month->end()->modify('-1 second'));
        $rate = $rates->on(min($today, $lastDay));

        return new Statement(
            $rate?->hourly->kopecks,
            $rate?->effectiveFrom,
            $minutes,
            $opening->kopecks,
            $accrued->kopecks,
            $advances->kopecks,
            $payouts->kopecks,
            $balance->closing()->kopecks,
            $this->describe($inMonth),
        );
    }

    /**
     * @param list<LedgerEntry> $entries
     *
     * @return list<array{id: string, kind: string, amount: int, date: string, comment: string, reversed: bool, reversalOf: ?string}>
     */
    private function describe(array $entries): array
    {
        return array_map(fn (LedgerEntry $entry): array => [
            'id' => $entry->id,
            'kind' => $entry->kind->value,
            'amount' => $entry->amount->kopecks,
            'date' => $entry->date,
            'comment' => $entry->comment,
            'reversed' => null === $entry->reversalOf && $this->payroll->isReversed($entry->id),
            'reversalOf' => $entry->reversalOf,
        ], $entries);
    }
}
