<?php

declare(strict_types=1);

namespace App\Shifts\Application;

use App\Shared\Application\Transaction;
use App\Shared\Domain\NotFound;
use App\Shared\Domain\RuleViolation;
use Psr\Clock\ClockInterface;

final readonly class AddPhoto
{
    public const int MAX_PER_SHIFT = 20;

    public function __construct(
        private ShiftRepository $shifts,
        private PhotoRepository $photos,
        private PhotoStorage $storage,
        private Transaction $transaction,
        private ClockInterface $clock,
    ) {
    }

    public function handle(string $personId, string $shiftId, string $photoId, string $sourcePath): void
    {
        $this->transaction->run(function () use ($personId, $shiftId, $photoId, $sourcePath): void {
            $this->shifts->lockPerson($personId);
            $shift = $this->shifts->find($shiftId);
            if (null === $shift || $shift->personId !== $personId) {
                throw new NotFound('shift_not_found', 'Зміну не знайдено');
            }
            if (null !== $shift->finishMark()) {
                throw new RuleViolation('shift_already_finished', 'Фото додаються лише під час зміни');
            }
            if ($this->photos->count($shiftId) >= self::MAX_PER_SHIFT) {
                throw new RuleViolation('too_many_photos', 'До зміни можна додати не більше 20 фото');
            }
            if ($this->photos->add($photoId, $shiftId, $this->clock->now())) {
                $this->storage->store($photoId, $sourcePath);
            }
        });
    }
}
