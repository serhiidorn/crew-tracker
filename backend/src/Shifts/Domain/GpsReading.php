<?php

declare(strict_types=1);

namespace App\Shifts\Domain;

use App\Shared\Domain\RuleViolation;

/** A phone reading. Accuracy is the error radius in metres, null if the phone did not report it. */
final readonly class GpsReading
{
    public function __construct(public Coordinates $point, public ?float $accuracyMeters)
    {
        if (null !== $accuracyMeters && (!is_finite($accuracyMeters) || $accuracyMeters < 0)) {
            throw new RuleViolation('bad_accuracy', 'Некоректна точність геолокації');
        }
    }
}
