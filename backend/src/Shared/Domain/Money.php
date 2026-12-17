<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/** Money in kopecks, an integer. Negative amounts are allowed and mean debt. */
final readonly class Money
{
    public function __construct(public int $kopecks)
    {
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function plus(self $other): self
    {
        return new self($this->kopecks + $other->kopecks);
    }

    public function minus(self $other): self
    {
        return new self($this->kopecks - $other->kopecks);
    }

    /** Pay for minutes at an hourly rate. The only rounding rule in the project: to a kopeck, half up. */
    public function forMinutes(int $minutes): self
    {
        return new self(intdiv($this->kopecks * $minutes + 30, 60));
    }
}
