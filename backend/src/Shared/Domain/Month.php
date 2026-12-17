<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/** Calendar month of the company. */
final readonly class Month implements \Stringable
{
    private function __construct(private string $value)
    {
    }

    public static function fromString(string $value): self
    {
        if (1 !== preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $value)) {
            throw new RuleViolation('bad_month', 'Місяць має бути у вигляді 2026-11');
        }

        return new self($value);
    }

    public static function of(\DateTimeImmutable $time): self
    {
        return new self(CompanyTime::local($time)->format('Y-m'));
    }

    public function start(): \DateTimeImmutable
    {
        return CompanyTime::utc(new \DateTimeImmutable($this->value.'-01 00:00:00', CompanyTime::zone()));
    }

    /** First moment of the next month, exclusive. */
    public function end(): \DateTimeImmutable
    {
        return CompanyTime::utc(CompanyTime::local($this->start())->modify('first day of next month'));
    }

    public function isOver(\DateTimeImmutable $now): bool
    {
        return $now >= $this->end();
    }

    public function isAfter(self $other): bool
    {
        return $this->value > $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
