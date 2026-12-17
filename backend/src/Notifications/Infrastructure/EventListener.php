<?php

declare(strict_types=1);

namespace App\Notifications\Infrastructure;

use App\Absences\Contract\AbsenceDecided;
use App\Absences\Contract\AbsenceRequested;
use App\Notifications\Application\Notifier;
use App\Payroll\Contract\MoneyIssued;
use App\Shifts\Contract\ShiftLeftOpen;
use App\Shifts\Contract\ShiftMarked;
use App\Shifts\Contract\WorkerMissing;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/** Binds queue messages to the notifier, so that the notifier itself stays free of Symfony. */
final readonly class EventListener
{
    public function __construct(private Notifier $notifier)
    {
    }

    #[AsMessageHandler]
    public function onShiftMarked(ShiftMarked $event): void
    {
        $this->notifier->shiftMarked($event);
    }

    #[AsMessageHandler]
    public function onWorkerMissing(WorkerMissing $event): void
    {
        $this->notifier->workerMissing($event);
    }

    #[AsMessageHandler]
    public function onShiftLeftOpen(ShiftLeftOpen $event): void
    {
        $this->notifier->shiftLeftOpen($event);
    }

    #[AsMessageHandler]
    public function onAbsenceRequested(AbsenceRequested $event): void
    {
        $this->notifier->absenceRequested($event);
    }

    #[AsMessageHandler]
    public function onAbsenceDecided(AbsenceDecided $event): void
    {
        $this->notifier->absenceDecided($event);
    }

    #[AsMessageHandler]
    public function onMoneyIssued(MoneyIssued $event): void
    {
        $this->notifier->moneyIssued($event);
    }
}
