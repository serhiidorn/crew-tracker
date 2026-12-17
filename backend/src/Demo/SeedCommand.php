<?php

declare(strict_types=1);

namespace App\Demo;

use App\Absences\Application\AbsenceRepository;
use App\Absences\Domain\AbsenceRequest;
use App\Absences\Domain\AbsenceStatus;
use App\Identity\Application\PasswordHasher;
use App\Identity\Application\PersonRepository;
use App\Identity\Domain\Crew;
use App\Identity\Domain\Person;
use App\Identity\Domain\Role;
use App\Payroll\Application\PayrollRepository;
use App\Payroll\Domain\EntryKind;
use App\Payroll\Domain\LedgerEntry;
use App\Payroll\Domain\Rate;
use App\Shared\Domain\CompanyTime;
use App\Shared\Domain\Money;
use App\Shared\Domain\Month;
use App\Shared\Infrastructure\Row;
use App\Shifts\Application\ShiftRepository;
use App\Shifts\Domain\Coordinates;
use App\Shifts\Domain\GpsReading;
use App\Shifts\Domain\Mark;
use App\Shifts\Domain\MarkTiming;
use App\Shifts\Domain\Shift;
use App\Shifts\Domain\Timesheet;
use App\Shifts\Domain\TimesheetStatus;
use App\Shifts\Domain\WorkZone;
use App\Sites\Application\SiteRepository;
use App\Sites\Domain\Site;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\WhenNot;
use Symfony\Component\Uid\Uuid;

/** Wipes the database and fills it with a made-up company. Real Telegram links of demo people survive. */
#[WhenNot('prod')]
#[AsCommand('demo:seed', 'Wipes the database and creates demo data')]
final readonly class SeedCommand
{
    /** Far above any real account, so the bot never writes to a stranger. */
    private const int FAKE_TELEGRAM_ID = 9_000_000_000_000_000;
    private const float DEGREES_PER_METER = 1 / 111_195;

    /** name, address, latitude, longitude, radius */
    private const array SITES = [
        'lypky' => ['ЖК «Липовий двір»', 'вул. Садова, секція 2', 50.3958, 30.6228, 120],
        'school' => ['Школа «Обрій», реконструкція', 'вул. Шкільна, корпус Б', 50.4632, 30.4021, 90],
        'depot' => ['Склад «Північ»', 'Промислова зона, ділянка 14', 50.5147, 30.4969, 200],
        'office' => ['Офіс на Набережній', 'вул. Набережна, 5 поверх', 50.4411, 30.5689, 80],
        'cottage' => ['Котеджі «Соснове»', 'ділянки 3–9', 50.3562, 30.4473, 250],
    ];

    private const array CREWS = [
        'concrete' => ['Моноліт', '08:00', ['lypky', 'depot']],
        'finish' => ['Оздоблення', '08:30', ['school', 'office']],
        'facade' => ['Фасад і покрівля', '08:00', ['cottage', 'lypky']],
    ];

    /** crew => name => hourly rate in hryvnias */
    private const array WORKERS = [
        'concrete' => ['Андрій Косар' => 210, 'Богдан Лемешко' => 195, 'Василь Турчин' => 230, 'Григорій Пальчик' => 185, 'Денис Округ' => 200],
        'finish' => ['Євген Майстрюк' => 220, 'Захар Плиточка' => 240, 'Ірина Колір' => 215, 'Костянтин Шпак' => 190, 'Лідія Рівна' => 225],
        'facade' => ['Максим Драбина' => 235, 'Назар Карниз' => 205, 'Олег Черепиця' => 245, 'Павло Риштун' => 190],
    ];

    private const array FOREMEN = ['concrete' => 'Роман Будник', 'finish' => 'Світлана Гармаш', 'facade' => 'Тарас Вишка'];

    private Randomizer $random;

    public function __construct(
        private Connection $connection,
        private PersonRepository $people,
        private PasswordHasher $passwords,
        private SiteRepository $sites,
        private ShiftRepository $shifts,
        private PayrollRepository $payroll,
        private AbsenceRepository $absences,
        private ClockInterface $clock,
        #[Autowire(env: 'ADMIN_PASSWORD')] #[\SensitiveParameter] private string $adminPassword,
    ) {
        // A fixed seed: the same people and the same numbers after every run.
        $this->random = new Randomizer(new Mt19937(7));
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $this->connection->transactional(fn () => $this->seed());
        $io->success('Demo data is ready');

        return Command::SUCCESS;
    }

    private function seed(): void
    {
        $now = $this->clock->now();
        $links = $this->connection->fetchAllKeyValue('SELECT id, telegram_id FROM identity_person WHERE telegram_id < ?', [self::FAKE_TELEGRAM_ID]);
        $this->connection->executeStatement(
            'TRUNCATE audit_log, notifications_sent, absences_request, payroll_entry, payroll_rate, shifts_alert, shifts_timesheet,
             shifts_photo, shifts_shift, sites_site, identity_invitation, identity_person, identity_crew, messenger_messages',
        );

        foreach (self::SITES as $key => [$name, $address, $latitude, $longitude, $radius]) {
            $this->sites->save(new Site(self::id("site-$key"), $name, $address, $latitude, $longitude, $radius, true));
        }

        $ownerId = $this->person('Оксана Верхова', Role::Owner, null, $links, null, 'owner');
        foreach (self::CREWS as $key => [$name, $workStart]) {
            $this->people->saveCrew(new Crew(self::id("crew-$key"), $name, $workStart, [1, 2, 3, 4, 5]));
        }
        foreach (self::FOREMEN as $crew => $name) {
            $this->person($name, Role::Foreman, $crew, $links, null, 'concrete' === $crew ? 'foreman' : "foreman-$crew");
        }

        $thisMonth = Month::of($now);
        $lastMonth = Month::of($thisMonth->start()->modify('-1 day'));
        $firstMonth = Month::of($lastMonth->start()->modify('-1 day'));

        $fakeTelegramId = self::FAKE_TELEGRAM_ID;
        $index = 0;
        foreach (self::WORKERS as $crew => $workers) {
            foreach ($workers as $name => $hourly) {
                $personId = $this->person($name, Role::Worker, $crew, $links, ++$fakeTelegramId);
                $this->payroll->saveRate($personId, new Rate(CompanyTime::date($firstMonth->start()->modify('-60 days')), new Money($hourly * 100)));
                if (0 === $index % 4) {
                    $this->payroll->saveRate($personId, new Rate("$lastMonth-16", new Money(($hourly + 15) * 100)));
                }
                $this->history($personId, $crew, $firstMonth->start(), $now, $index);
                $this->money($personId, $hourly, [$firstMonth, $lastMonth, $thisMonth], $now);
                $this->shifts->saveTimesheet(new Timesheet($personId, $firstMonth, TimesheetStatus::Approved));
                if (0 !== $index % 3) {
                    $this->shifts->saveTimesheet(new Timesheet($personId, $lastMonth, TimesheetStatus::Submitted));
                }
                $this->today($personId, $crew, $now, $index);
                ++$index;
            }
        }

        $this->dayOffs($now);
        foreach ([
            ['-26 hours', 'rate_set', 'Олег Черепиця: ставка 245,00 грн/год з '.CompanyTime::show(CompanyTime::date($firstMonth->start()))],
            ['-20 hours', 'timesheet_submitted', 'Табель за '.CompanyTime::show((string) $lastMonth).', Богдан Лемешко: подано'],
            ['-19 hours', 'site_saved', 'Об’єкт Склад «Північ»: радіус 200 м, працює'],
        ] as [$offset, $action, $summary]) {
            $this->connection->insert('audit_log', [
                'happened_at' => Row::sqlTime($now->modify($offset)), 'actor_id' => $ownerId, 'action' => $action, 'summary' => $summary,
            ]);
        }
    }

    /** @param array<mixed> $links */
    private function person(string $name, Role $role, ?string $crew, array $links, ?int $fakeTelegramId, ?string $login = null): string
    {
        $id = self::id("person-$name");
        $link = $links[$id] ?? null;
        $this->people->save(new Person(
            $id, $name, $role, null === $crew ? null : self::id("crew-$crew"), is_numeric($link) ? (int) $link : $fakeTelegramId,
        ));
        if (null !== $login) {
            $this->people->saveCredentials($id, $login, $this->passwords->hash($this->adminPassword));
        }

        return $id;
    }

    private function history(string $personId, string $crew, \DateTimeImmutable $from, \DateTimeImmutable $now, int $index): void
    {
        $today = CompanyTime::date($now);
        for ($day = CompanyTime::local($from); $day->format('Y-m-d') < $today; $day = $day->modify('+1 day')) {
            $saturday = '6' === $day->format('N') && $this->chance(25);
            if ('7' === $day->format('N') || ('6' === $day->format('N') && !$saturday) || $this->chance(6)) {
                continue;
            }
            $start = $day->modify(self::CREWS[$crew][1])->modify($this->random->getInt(-12, 14).' minutes');
            $finish = $start->modify(($saturday ? $this->random->getInt(300, 380) : $this->random->getInt(490, 590)).' minutes');
            $siteKey = self::CREWS[$crew][2][(int) $this->chance(30)];
            $deferred = $this->chance(5);

            $yesterday = $day->modify('+1 day')->format('Y-m-d') === $today;
            if ($yesterday && 8 === $index) {
                // Someone forgot to finish the shift yesterday.
                $this->shift($personId, $siteKey, $start, null, false, $deferred);
                continue;
            }
            $this->shift($personId, $siteKey, $start, $finish, $this->chance(3), $deferred);
        }
    }

    private function today(string $personId, string $crew, \DateTimeImmutable $now, int $index): void
    {
        // 3 is absent, 6 did not show up, 8 still has yesterday's shift open.
        if (\in_array($index, [3, 6, 8], true)) {
            return;
        }
        $planned = CompanyTime::local($now)->modify(self::CREWS[$crew][1])->modify($this->random->getInt(-12, 14).' minutes');
        $start = min($planned, $now->modify('-'.$this->random->getInt(15, 55).' minutes'));
        $this->shift($personId, self::CREWS[$crew][2][$index % 2], $start, null, 11 === $index, 4 === $index);
    }

    private function shift(
        string $personId,
        string $siteKey,
        \DateTimeImmutable $start,
        ?\DateTimeImmutable $finish,
        bool $startsOffSite,
        bool $startDeferred,
    ): void {
        $id = self::id("shift-$personId-{$start->format('c')}");
        $this->shifts->save(new Shift(
            $id,
            $personId,
            self::id("site-$siteKey"),
            $this->mark($siteKey, $start, $startsOffSite, $startDeferred),
            null === $finish ? null : $this->mark($siteKey, $finish, false, false),
        ));
    }

    private function mark(string $siteKey, \DateTimeImmutable $at, bool $offSite, bool $deferred): Mark
    {
        [, , $latitude, $longitude, $radius] = self::SITES[$siteKey];
        $accuracy = $this->random->getInt(5, 18);
        $distance = $offSite ? $radius + $this->random->getInt(180, 600) : $this->random->getInt(3, max(4, $radius - $accuracy - 2));
        $angle = deg2rad($this->random->getInt(0, 359));
        $point = new Coordinates(
            $latitude + $distance * cos($angle) * self::DEGREES_PER_METER,
            $longitude + $distance * sin($angle) * self::DEGREES_PER_METER / cos(deg2rad($latitude)),
        );
        $received = $deferred ? $at->modify('+'.$this->random->getInt(12, 90).' minutes') : $at;
        $now = $this->clock->now();
        $received = min($received, $now);

        return Mark::take(
            new GpsReading($point, $accuracy),
            new WorkZone(new Coordinates($latitude, $longitude), $radius),
            new MarkTiming($at, $received, $received),
        );
    }

    /** @param list<Month> $months */
    private function money(string $personId, int $hourly, array $months, \DateTimeImmutable $now): void
    {
        $today = CompanyTime::date($now);
        foreach ($months as $i => $month) {
            $advance = $this->random->getInt(8, 14) * 500 * 100;
            $this->entry($personId, EntryKind::Advance, $advance, "$month-15", '', $today);
            if ($i > 0) {
                // Pay for the previous month, rounded so that a small balance is left.
                $this->entry($personId, EntryKind::Payout, intdiv($hourly * 165 * 100 - $advance, 50_000) * 50_000, "$month-05", 'За '.CompanyTime::show((string) $months[$i - 1]), $today);
            }
        }
    }

    private function entry(string $personId, EntryKind $kind, int $kopecks, string $date, string $comment, string $today): void
    {
        if ($date <= $today) {
            $this->payroll->addEntry(new LedgerEntry(self::id("entry-$personId-{$kind->value}-$date"), $personId, $kind, new Money($kopecks), $date, $comment));
        }
    }

    private function dayOffs(\DateTimeImmutable $now): void
    {
        $day = static fn (string $offset): string => CompanyTime::date($now->modify($offset));
        foreach ([
            ['Григорій Пальчик', $day('today'), $day('today'), 'До лікаря', AbsenceStatus::Approved, null],
            ['Ірина Колір', $day('+3 days'), $day('+4 days'), 'Сімейні справи', AbsenceStatus::Pending, null],
            ['Назар Карниз', $day('+7 days'), $day('+7 days'), '', AbsenceStatus::Pending, null],
            ['Андрій Косар', $day('-9 days'), $day('-9 days'), 'Переїзд', AbsenceStatus::Rejected, 'Того дня заливка, замінити нікому'],
        ] as [$name, $from, $to, $comment, $status, $note]) {
            $this->absences->save(new AbsenceRequest(self::id("absence-$name"), self::id("person-$name"), $from, $to, $comment, $status, $note));
        }
    }

    private function chance(int $percent): bool
    {
        return $this->random->getInt(1, 100) <= $percent;
    }

    private static function id(string $name): string
    {
        return Uuid::v5(Uuid::fromString(Uuid::NAMESPACE_URL), "crew-app/$name")->toRfc4122();
    }
}
