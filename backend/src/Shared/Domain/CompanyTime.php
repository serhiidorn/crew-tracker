<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/** Time is stored in UTC, company days and months follow Kyiv time. */
final class CompanyTime
{
    public static function zone(): \DateTimeZone
    {
        return new \DateTimeZone('Europe/Kyiv');
    }

    public static function utc(\DateTimeImmutable $time): \DateTimeImmutable
    {
        return $time->setTimezone(new \DateTimeZone('UTC'));
    }

    public static function local(\DateTimeImmutable $time): \DateTimeImmutable
    {
        return $time->setTimezone(self::zone());
    }

    /** "2026-11-10" or "2026-11" the way people write it: 10.11.2026, 11.2026. */
    public static function show(string $date): string
    {
        return implode('.', array_reverse(explode('-', $date)));
    }

    public static function date(\DateTimeImmutable $time): string
    {
        return self::local($time)->format('Y-m-d');
    }
}
