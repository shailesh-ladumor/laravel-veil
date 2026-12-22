<?php

declare(strict_types=1);

namespace Ladumor\Veil\Checksums;

/**
 * Luhn mod 36 over the alphabet 0-9A-Z (used by the Indian GSTIN).
 *
 * Source: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/luhn.py
 *         https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/in_/gstin.py
 */
final class LuhnMod36
{
    public const ALPHABET = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    public static function isValid(string $number): bool
    {
        return Luhn::isValid(strtoupper($number), self::ALPHABET);
    }

    public static function checkCharacter(string $number): string
    {
        return Luhn::checkCharacter(strtoupper($number), self::ALPHABET);
    }
}
