<?php

declare(strict_types=1);

namespace App\Identity\Application;

final class InvitationCode
{
    /** No 0/O and 1/I/L: the code may be typed by hand. */
    private const string ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    private const int LENGTH = 10;

    public static function generate(): string
    {
        $code = '';
        for ($i = 0; $i < self::LENGTH; ++$i) {
            $code .= self::ALPHABET[random_int(0, \strlen(self::ALPHABET) - 1)];
        }

        return $code;
    }

    public static function hash(#[\SensitiveParameter] string $code): string
    {
        return hash('sha256', strtoupper(trim($code)));
    }
}
