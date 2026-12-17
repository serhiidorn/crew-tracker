<?php

declare(strict_types=1);

namespace App\Tests\Feature;

use App\Shared\Application\EventPublisher;
use App\Shared\Application\Transaction;
use App\Shifts\Contract\ShiftsChanged;
use App\Tests\Support\ApiTestCase;

final class OutboxTest extends ApiTestCase
{
    public function testEventDisappearsTogetherWithTheChange(): void
    {
        try {
            self::service(Transaction::class)->run(static function (): never {
                self::service(EventPublisher::class)->publish(new ShiftsChanged(self::WORKER));
                throw new \DomainException('the change failed');
            });
        } catch (\DomainException) {
        }

        self::assertSame(0, self::scalar('SELECT count(*) FROM messenger_messages'));
    }

    public function testEventIsStoredWithTheChange(): void
    {
        self::service(Transaction::class)->run(static function (): void {
            self::service(EventPublisher::class)->publish(new ShiftsChanged(self::WORKER));
        });

        self::assertSame(1, self::scalar('SELECT count(*) FROM messenger_messages'));
    }
}
