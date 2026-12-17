<?php

declare(strict_types=1);

namespace App\Identity\Application;

use App\Shared\Application\Transaction;
use App\Shared\Domain\NotFound;
use App\Shared\Domain\RuleViolation;
use Psr\Clock\ClockInterface;

/** Ties a Telegram account to a person. The account id must already be proven by Telegram. */
final readonly class AcceptInvitation
{
    public function __construct(private PersonRepository $people, private Transaction $transaction, private ClockInterface $clock)
    {
    }

    /** @return string name of the person */
    public function handle(#[\SensitiveParameter] string $code, int $telegramId): string
    {
        return $this->transaction->run(function () use ($code, $telegramId): string {
            $invitation = $this->people->findInvitation(InvitationCode::hash($code))
                ?? throw new NotFound('invitation_not_found', 'Такого запрошення немає');
            $person = $this->people->find($invitation->personId) ?? throw new NotFound('person_not_found', 'Людину не знайдено');

            $holder = $this->people->findByTelegramId($telegramId);
            if (null !== $holder && $holder->id !== $person->id) {
                throw new RuleViolation('telegram_taken', 'Цей Telegram уже прив’язано до іншої людини');
            }

            $invitation->accept($this->clock->now());
            $person->linkTelegram($telegramId);
            $this->people->saveInvitation($invitation);
            $this->people->save($person);

            return $person->name();
        });
    }
}
