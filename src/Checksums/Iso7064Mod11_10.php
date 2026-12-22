<?php

declare(strict_types=1);

namespace Ladumor\Veil\Checksums;

/**
 * ISO 7064 Mod 11, 10 (hybrid system; used by the German Steuer-IdNr and USt-IdNr).
 *
 * Source: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/iso7064/mod_11_10.py
 */
final class Iso7064Mod11_10
{
    public static function checksum(string $number): ?int
    {
        if ($number === '' || ! ctype_digit($number)) {
            return null;
        }

        $check = 5;

        foreach (str_split($number) as $digit) {
            $check = ((($check ?: 10) * 2) % 11 + (int) $digit) % 10;
        }

        return $check;
    }

    public static function isValid(string $number): bool
    {
        return self::checksum($number) === 1;
    }

    public static function checkDigit(string $number): string
    {
        $value = (1 - ((self::checksum($number) ?: 10) * 2) % 11) % 10;

        // Python's modulo is always positive; PHP's keeps the sign of the dividend.
        return (string) (($value + 10) % 10);
    }
}
