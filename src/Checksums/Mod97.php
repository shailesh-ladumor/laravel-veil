<?php

declare(strict_types=1);

namespace Ladumor\Veil\Checksums;

/**
 * ISO 7064 Mod 97-10 (used by IBAN).
 *
 * Source: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/iso7064/mod_97_10.py
 *         ISO 13616-1:2020, section 6.
 */
final class Mod97
{
    /**
     * Letters become 10..35, then the number is reduced mod 97 in chunks to avoid big integers.
     */
    public static function checksum(string $number): ?int
    {
        $number = strtoupper($number);

        if ($number === '' || ! ctype_alnum($number)) {
            return null;
        }

        $digits = '';

        foreach (str_split($number) as $char) {
            $digits .= ctype_digit($char) ? $char : (string) (ord($char) - 55);
        }

        $remainder = 0;

        foreach (str_split($digits, 7) as $chunk) {
            $remainder = (int) ($remainder.$chunk) % 97;
        }

        return $remainder;
    }

    public static function isValid(string $number): bool
    {
        return self::checksum($number) === 1;
    }

    /**
     * The two check digits to append to the given number.
     */
    public static function checkDigits(string $number): string
    {
        return sprintf('%02d', 98 - (self::checksum($number.'00') ?? 0));
    }
}
