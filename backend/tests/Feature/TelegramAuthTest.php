<?php

declare(strict_types=1);

namespace App\Tests\Feature;

use App\Identity\Application\PersonRepository;
use App\Identity\Domain\Person;
use App\Identity\Domain\Role;
use App\Tests\Support\ApiTestCase;
use App\Tests\Support\RecordingBot;
use Symfony\Component\Clock\Clock;

final class TelegramAuthTest extends ApiTestCase
{
    public function testSignedRequestIsRecognised(): void
    {
        $this->app(self::WORKER_TG, 'GET', '/api/app/me');

        self::assertResponseIsSuccessful();
        self::assertSame('Робітник', $this->json('name'));
    }

    public function testForgedIdentityIsRejected(): void
    {
        $forged = str_replace((string) self::WORKER_TG, (string) self::OWNER_TG, self::initData(self::WORKER_TG));

        $this->client->jsonRequest('GET', '/api/app/me', server: ['HTTP_AUTHORIZATION' => "tma $forged"]);
        $this->assertError(401, 'bad_signature');

        $this->client->jsonRequest('GET', '/api/app/me');
        $this->assertError(401, 'bad_signature');
    }

    public function testOldSignatureExpires(): void
    {
        $old = self::initData(self::WORKER_TG, Clock::get()->now()->getTimestamp() - 24 * 3600 - 1);

        $this->client->jsonRequest('GET', '/api/app/me', server: ['HTTP_AUTHORIZATION' => "tma $old"]);

        $this->assertError(401, 'session_expired');
    }

    public function testDisabledPersonLosesAccess(): void
    {
        self::service(PersonRepository::class)->save(new Person(self::WORKER, 'Робітник', Role::Worker, self::CREW_A, self::WORKER_TG, false));

        $this->app(self::WORKER_TG, 'GET', '/api/app/me');

        $this->assertError(401, 'person_inactive');
    }

    public function testInvitationTiesTelegramOnce(): void
    {
        $newcomer = '0b000000-0000-4000-8000-000000000009';
        $this->login('owner');
        $this->admin('PUT', "/people/$newcomer", ['name' => 'Новий', 'role' => 'worker', 'crewId' => self::CREW_A]);
        self::assertResponseStatusCodeSame(204);
        $this->admin('POST', "/people/$newcomer/invitation");
        $code = $this->json('code');
        self::assertIsString($code);

        $this->app(777, 'GET', '/api/app/me');
        $this->assertError(401, 'not_invited');

        $this->app(777, 'POST', '/api/invitation', ['code' => strtolower($code)]);
        self::assertResponseIsSuccessful();
        $this->app(777, 'GET', '/api/app/me');
        self::assertSame('Новий', $this->json('name'));

        $this->app(778, 'POST', '/api/invitation', ['code' => $code]);
        $this->assertError(409, 'invitation_used');
    }

    public function testInvitationCannotBeGuessedForever(): void
    {
        for ($i = 0; $i < 10; ++$i) {
            $this->app(779, 'POST', '/api/invitation', ['code' => "WRONG$i"]);
            $this->assertError(404, 'invitation_not_found');
        }
        $this->app(779, 'POST', '/api/invitation', ['code' => 'WRONG']);

        $this->assertError(429, 'too_many_requests');
    }

    public function testWebhookNeedsSecret(): void
    {
        $update = ['message' => ['text' => '/start', 'chat' => ['id' => 777, 'type' => 'private']]];

        $this->client->jsonRequest('POST', '/api/telegram/webhook', $update);
        $this->assertError(404, 'not_found');

        $this->client->jsonRequest('POST', '/api/telegram/webhook', $update, ['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN' => 'test-secret']);
        self::assertResponseStatusCodeSame(204);
        self::assertSame([777], self::notifiedChats());
        self::assertStringContainsString('запрошення', self::service(RecordingBot::class)->sent[0][1]);
    }
}
