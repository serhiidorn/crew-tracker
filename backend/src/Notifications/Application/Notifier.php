<?php

declare(strict_types=1);

namespace App\Notifications\Application;

use App\Absences\Contract\AbsenceDecided;
use App\Absences\Contract\AbsenceRequested;
use App\Identity\Contract\PersonDirectory;
use App\Identity\Contract\PersonInfo;
use App\Payroll\Contract\MoneyIssued;
use App\Shared\Application\TelegramBot;
use App\Shared\Application\Transaction;
use App\Shared\Domain\CompanyTime;
use App\Shifts\Contract\ShiftLeftOpen;
use App\Shifts\Contract\ShiftMarked;
use App\Shifts\Contract\WorkerMissing;
use App\Sites\Contract\SiteDirectory;

/** Turns events into Telegram messages. */
final readonly class Notifier
{
    public function __construct(
        private PersonDirectory $people,
        private SiteDirectory $sites,
        private TelegramBot $bot,
        private SentLog $sent,
        private Transaction $transaction,
    ) {
    }

    public function shiftMarked(ShiftMarked $event): void
    {
        if (!$event->offSite) {
            return;
        }
        $this->toSupervisors($event->personId, "mark:{$event->shiftId}:{$event->kind}", \sprintf(
            "⚠️ Відмітка поза об’єктом\n%s, %s зміни о %s\n%s: %d м від центру%s",
            $this->people->get($event->personId)->name,
            ShiftMarked::START === $event->kind ? 'початок' : 'кінець',
            CompanyTime::local($event->at)->format('H:i'),
            $this->sites->get($event->siteId)->name,
            $event->distanceMeters ?? 0,
            $event->deferred ? "\nВідправлено без зв’язку, надійшло пізніше" : '',
        ));
    }

    public function workerMissing(WorkerMissing $event): void
    {
        $person = $this->people->get($event->personId);
        $this->toSupervisors($person->id, "missing:{$person->id}:{$event->date}", \sprintf(
            "🕗 Не вийшов на зміну\n%s, бригада «%s», початок о %s", $person->name, $person->crewName ?? '', $person->workStart ?? '',
        ));
    }

    public function shiftLeftOpen(ShiftLeftOpen $event): void
    {
        $person = $this->people->get($event->personId);
        $start = CompanyTime::local($event->startedAt)->format('d.m о H:i');
        $key = "open:{$event->shiftId}";

        $this->toSupervisors($person->id, $key, "⏱ Зміну не закрито\n{$person->name}, початок $start. Виправте час у табелі.");
        $this->to($person, $key, "Схоже, ви забули завершити зміну, почату $start. Завершіть її або зверніться до виконроба.");
    }

    public function absenceRequested(AbsenceRequested $event): void
    {
        $this->toSupervisors($event->personId, "absence:{$event->requestId}", \sprintf(
            "📅 Заявка на вихідний\n%s, %s", $this->people->get($event->personId)->name, self::period($event->from, $event->to),
        ));
    }

    public function absenceDecided(AbsenceDecided $event): void
    {
        $this->to($this->people->get($event->personId), "absence-decided:{$event->requestId}", \sprintf(
            'Вихідний %s: %s%s',
            self::period($event->from, $event->to),
            $event->approved ? 'погоджено ✅' : 'відхилено',
            null === $event->note ? '' : "\nПричина: {$event->note}",
        ));
    }

    public function moneyIssued(MoneyIssued $event): void
    {
        $this->to($this->people->get($event->personId), "money:{$event->entryId}", \sprintf(
            '%s: %s грн. Залишок видно в застосунку.',
            'advance' === $event->kind ? 'Аванс' : 'Виплата',
            number_format($event->amountKopecks / 100, 2, ',', ' '),
        ));
    }

    private function toSupervisors(string $personId, string $key, string $text): void
    {
        foreach ($this->people->supervisorsOf($personId) as $supervisor) {
            $this->to($supervisor, $key, $text);
        }
    }

    /**
     * The record and the message go together: a failed send rolls the record back and is retried.
     * Only a crash between a successful send and the commit can repeat a message.
     */
    private function to(PersonInfo $person, string $key, string $text): void
    {
        $chatId = $person->telegramId;
        if (null === $chatId || !$person->active) {
            return;
        }
        $this->transaction->run(function () use ($key, $chatId, $text): void {
            if ($this->sent->markSent($key, $chatId)) {
                $this->bot->send($chatId, $text);
            }
        });
    }

    private static function period(string $from, string $to): string
    {
        $format = static fn (string $date): string => new \DateTimeImmutable($date)->format('d.m');

        return $from === $to ? $format($from) : $format($from).'–'.$format($to);
    }
}
