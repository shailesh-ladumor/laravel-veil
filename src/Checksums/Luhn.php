<?php

declare(strict_types=1);

namespace Ladumor\Veil\Checksums;

/**
 * Luhn and Luhn mod N.
 *
 * Source: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/luhn.py
 *         ISO/IEC 7812-1, Annex B.
 */
final class Luhn
{
    public const DIGITS = '0123456789';

    public static function checksum(string $number, string $alphabet = self::DIGITS): ?int
    {
        $n = strlen($alphabet);
        $sum = 0;
        $chars = str_split(strrev($number));

        foreach ($chars as $i => $char) {
            $value = strpos($alphabet, $char);

            if ($value === false || $char === '') {
                return null;
            }

            if ($i % 2 === 0) {
                $sum += $value;
            } else {
                $doubled = $value * 2;
                $sum += intdiv($doubled, $n) + ($doubled % $n);
            }
        }

        return $sum % $n;
    }

    public static function isValid(string $number, string $alphabet = self::DIGITS): bool
    {
        return $number !== '' && self::checksum($number, $alphabet) === 0;
    }

    public static function checkCharacter(string $number, string $alphabet = self::DIGITS): string
    {
        $checksum = self::checksum($number.$alphabet[0], $alphabet) ?? 0;

        return $alphabet[(strlen($alphabet) - $checksum) % strlen($alphabet)];
    }
}
