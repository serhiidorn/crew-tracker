<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity;

use App\Identity\Domain\Invitation;
use App\Shared\Domain\RuleViolation;
use PHPUnit\Framework\TestCase;

final class InvitationTest extends TestCase
{
    public function testWorksOnceAndOnlyBeforeExpiry(): void
    {
        $now = new \DateTimeImmutable('2026-12-01 10:00 UTC');

        $used = Invitation::issue('hash', 'person', $now);
        $used->accept($now->modify('+6 days'));
        self::assertRejected('invitation_used', $used, $now->modify('+6 days'));

        self::assertRejected('invitation_expired', Invitation::issue('hash', 'person', $now), $now->modify('+7 days'));
    }

    private static function assertRejected(string $reason, Invitation $invitation, \DateTimeImmutable $at): void
    {
        try {
            $invitation->accept($at);
            self::fail('The invitation must not work');
        } catch (RuleViolation $e) {
            self::assertSame($reason, $e->reason);
        }
    }
}
