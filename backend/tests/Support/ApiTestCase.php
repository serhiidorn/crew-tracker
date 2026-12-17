<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Identity\Application\PasswordHasher;
use App\Identity\Application\PersonRepository;
use App\Identity\Domain\Crew;
use App\Identity\Domain\Person;
use App\Identity\Domain\Role;
use App\Identity\Infrastructure\InitDataVerifier;
use App\Sites\Application\SiteRepository;
use App\Sites\Domain\Site;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;

/** Two crews, one site at 50.0, 30.0 with a 100 m radius, and Tuesday morning of 10 November 2026 in Kyiv. */
abstract class ApiTestCase extends WebTestCase
{
    use ClockSensitiveTrait;

    protected const string CREW_A = '0a000000-0000-4000-8000-000000000001';
    protected const string CREW_B = '0a000000-0000-4000-8000-000000000002';
    protected const string OWNER = '0b000000-0000-4000-8000-000000000001';
    protected const string FOREMAN = '0b000000-0000-4000-8000-000000000002';
    protected const string WORKER = '0b000000-0000-4000-8000-000000000003';
    protected const string OTHER_WORKER = '0b000000-0000-4000-8000-000000000004';
    protected const string SITE = '0c000000-0000-4000-8000-000000000001';
    protected const string SHIFT = '0d000000-0000-4000-8000-000000000001';
    protected const string SHIFT_2 = '0d000000-0000-4000-8000-000000000002';

    protected const int OWNER_TG = 501;
    protected const int FOREMAN_TG = 502;
    protected const int WORKER_TG = 503;
    protected const int OTHER_WORKER_TG = 504;

    private const string PASSWORD = 'correct horse battery';

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->at('2026-11-10 08:00');
        $this->client = self::createClient();
        // Keep one container for the whole test, so that doubles and the mocked clock survive between requests.
        $this->client->disableReboot();
        $this->createCompany();
    }

    protected function createCompany(): void
    {
        $people = self::service(PersonRepository::class);
        $people->saveCrew(new Crew(self::CREW_A, 'Моноліт', '08:00', [1, 2, 3, 4, 5]));
        $people->saveCrew(new Crew(self::CREW_B, 'Фасад', '08:00', [1, 2, 3, 4, 5]));
        $people->save(new Person(self::OWNER, 'Власниця', Role::Owner, null, self::OWNER_TG));
        $people->save(new Person(self::FOREMAN, 'Виконроб', Role::Foreman, self::CREW_A, self::FOREMAN_TG));
        $people->save(new Person(self::WORKER, 'Робітник', Role::Worker, self::CREW_A, self::WORKER_TG));
        $people->save(new Person(self::OTHER_WORKER, 'Інший', Role::Worker, self::CREW_B, self::OTHER_WORKER_TG));
        $hash = self::service(PasswordHasher::class)->hash(self::PASSWORD);
        $people->saveCredentials(self::OWNER, 'owner', $hash);
        $people->saveCredentials(self::FOREMAN, 'foreman', $hash);
        self::service(SiteRepository::class)->save(new Site(self::SITE, 'Об’єкт', '', 50.0, 30.0, 100, true));
    }

    protected function at(string $kyivTime): void
    {
        self::mockTime(new \DateTimeImmutable($kyivTime, new \DateTimeZone('Europe/Kyiv')));
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    protected static function service(string $class): object
    {
        $service = self::getContainer()->get($class);
        \assert($service instanceof $class);

        return $service;
    }

    protected function login(string $login, string $password = self::PASSWORD): void
    {
        $this->client->getCookieJar()->clear();
        $this->client->jsonRequest('POST', '/api/admin/login', ['login' => $login, 'password' => $password]);
    }

    /** @param array<string, mixed> $body */
    protected function admin(string $method, string $path, array $body = []): void
    {
        $this->client->jsonRequest($method, '/api/admin'.$path, $body);
    }

    /** @param array<string, mixed> $body */
    protected function app(int $telegramId, string $method, string $path, array $body = []): void
    {
        $this->client->jsonRequest($method, $path, $body, ['HTTP_AUTHORIZATION' => 'tma '.self::initData($telegramId)]);
    }

    protected static function initData(int $telegramId, ?int $authDate = null): string
    {
        $fields = [
            'auth_date' => (string) ($authDate ?? Clock::get()->now()->getTimestamp()),
            'query_id' => 'AAE',
            'user' => json_encode(['id' => $telegramId, 'first_name' => 'Іван + Co & Ко'], \JSON_THROW_ON_ERROR),
        ];
        $fields['hash'] = self::service(InitDataVerifier::class)->sign($fields);

        return http_build_query($fields);
    }

    /** @return array<string, mixed> a mark made right now, the given distance north of the site */
    protected static function mark(int $metersAway = 0, ?float $accuracy = 10, ?string $markedAt = null): array
    {
        $now = Clock::get()->now();

        return [
            'siteId' => self::SITE,
            'latitude' => 50.0 + $metersAway / 111_195,
            'longitude' => 30.0,
            'accuracy' => $accuracy,
            'markedAt' => null === $markedAt ? $now->format('c') : new \DateTimeImmutable($markedAt, new \DateTimeZone('Europe/Kyiv'))->format('c'),
            'sentAt' => $now->format('c'),
        ];
    }

    protected function startShift(int $telegramId = self::WORKER_TG, string $shiftId = self::SHIFT, int $metersAway = 0): void
    {
        $this->app($telegramId, 'PUT', "/api/app/shifts/$shiftId/start", self::mark($metersAway));
    }

    protected function finishShift(int $telegramId = self::WORKER_TG, string $shiftId = self::SHIFT): void
    {
        $this->app($telegramId, 'PUT', "/api/app/shifts/$shiftId/finish", self::mark());
    }

    /** A whole worked shift in Kyiv time. The clock stays at its end. */
    protected function work(string $date, string $from, string $to, string $shiftId = self::SHIFT): void
    {
        $this->at("$date $from");
        $this->startShift(shiftId: $shiftId);
        self::assertResponseIsSuccessful();
        $this->at("$date $to");
        $this->finishShift(shiftId: $shiftId);
        self::assertResponseIsSuccessful();
    }

    protected function assertError(int $status, string $code): void
    {
        self::assertResponseStatusCodeSame($status, (string) $this->client->getResponse()->getContent());
        self::assertSame($code, $this->json('error', 'code'));
    }

    /** Reads one value of the JSON answer. */
    protected function json(string|int ...$path): mixed
    {
        $value = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        foreach ($path as $key) {
            self::assertIsArray($value);
            self::assertArrayHasKey($key, $value);
            $value = $value[$key];
        }

        return $value;
    }

    protected static function scalar(string $sql): int|string
    {
        $value = self::service(Connection::class)->fetchOne($sql);

        return \is_int($value) || \is_string($value) ? $value : throw new \UnexpectedValueException($sql);
    }

    /** Delivers everything that waits in the outbox, $times times, as a worker that crashed before the acknowledgement would. */
    protected static function deliverEvents(int $times = 1): void
    {
        $transport = self::getContainer()->get('messenger.transport.async');
        $bus = self::service(MessageBusInterface::class);
        while ([] !== $envelopes = [...$transport->get()]) {
            foreach ($envelopes as $envelope) {
                for ($i = 0; $i < $times; ++$i) {
                    $bus->dispatch($envelope->with(new ReceivedStamp('async')));
                }
                $transport->ack($envelope);
            }
        }
    }

    /** @return list<int> chats that got a message, in order */
    protected static function notifiedChats(): array
    {
        return array_column(self::service(RecordingBot::class)->sent, 0);
    }
}
