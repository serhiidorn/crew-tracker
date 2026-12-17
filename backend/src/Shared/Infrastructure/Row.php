<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure;

use App\Shared\Domain\CompanyTime;

/** Type-checked result row: the driver returns mixed. */
final readonly class Row
{
    /** @param array<mixed> $values */
    public function __construct(private array $values)
    {
    }

    public static function fromJson(string $json): self
    {
        $values = json_decode($json, true, flags: \JSON_THROW_ON_ERROR);

        return new self(\is_array($values) ? $values : throw new \UnexpectedValueException('Expected a JSON object'));
    }

    public function string(string $key): string
    {
        return $this->stringOrNull($key) ?? throw new \UnexpectedValueException("Missing value: $key");
    }

    public function stringOrNull(string $key): ?string
    {
        $value = $this->values[$key] ?? null;

        return null === $value || \is_scalar($value) ? (null === $value ? null : (string) $value) : throw new \UnexpectedValueException("Not a string: $key");
    }

    public function int(string $key): int
    {
        return $this->intOrNull($key) ?? throw new \UnexpectedValueException("Missing value: $key");
    }

    public function intOrNull(string $key): ?int
    {
        $value = $this->values[$key] ?? null;

        return null === $value ? null : (is_numeric($value) ? (int) $value : throw new \UnexpectedValueException("Not a number: $key"));
    }

    public function float(string $key): float
    {
        return $this->floatOrNull($key) ?? throw new \UnexpectedValueException("Missing value: $key");
    }

    public function floatOrNull(string $key): ?float
    {
        $value = $this->values[$key] ?? null;

        return null === $value ? null : (is_numeric($value) ? (float) $value : throw new \UnexpectedValueException("Not a number: $key"));
    }

    public function bool(string $key): bool
    {
        return (bool) ($this->values[$key] ?? throw new \UnexpectedValueException("Missing value: $key"));
    }

    public function time(string $key): \DateTimeImmutable
    {
        return $this->timeOrNull($key) ?? throw new \UnexpectedValueException("Missing value: $key");
    }

    /** All time in the database is UTC. */
    public function timeOrNull(string $key): ?\DateTimeImmutable
    {
        $value = $this->stringOrNull($key);

        return null === $value ? null : new \DateTimeImmutable($value, new \DateTimeZone('UTC'));
    }

    public static function sqlTime(\DateTimeImmutable $time): string
    {
        return CompanyTime::utc($time)->format('Y-m-d H:i:s');
    }
}
