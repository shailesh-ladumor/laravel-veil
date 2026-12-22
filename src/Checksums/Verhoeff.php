<?php

declare(strict_types=1);

namespace Ladumor\Veil\Checksums;

/**
 * Verhoeff dihedral-group check digit (used by Aadhaar).
 *
 * Source: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/verhoeff.py
 */
final class Verhoeff
{
    private const MULTIPLICATION = [
        [0, 1, 2, 3, 4, 5, 6, 7, 8, 9],
        [1, 2, 3, 4, 0, 6, 7, 8, 9, 5],
        [2, 3, 4, 0, 1, 7, 8, 9, 5, 6],
        [3, 4, 0, 1, 2, 8, 9, 5, 6, 7],
        [4, 0, 1, 2, 3, 9, 5, 6, 7, 8],
        [5, 9, 8, 7, 6, 0, 4, 3, 2, 1],
        [6, 5, 9, 8, 7, 1, 0, 4, 3, 2],
        [7, 6, 5, 9, 8, 2, 1, 0, 4, 3],
        [8, 7, 6, 5, 9, 3, 2, 1, 0, 4],
        [9, 8, 7, 6, 5, 4, 3, 2, 1, 0],
    ];

    private const PERMUTATION = [
        [0, 1, 2, 3, 4, 5, 6, 7, 8, 9],
        [1, 5, 7, 6, 2, 8, 3, 0, 9, 4],
        [5, 8, 0, 3, 7, 9, 6, 1, 4, 2],
        [8, 9, 1, 6, 0, 4, 3, 5, 2, 7],
        [9, 4, 5, 3, 1, 2, 6, 8, 7, 0],
        [4, 2, 8, 6, 5, 7, 3, 9, 0, 1],
        [2, 7, 9, 3, 8, 0, 6, 4, 1, 5],
        [7, 0, 4, 6, 9, 1, 3, 2, 5, 8],
    ];

    public static function checksum(string $number): ?int
    {
        if ($number === '' || ! ctype_digit($number)) {
            return null;
        }

        $check = 0;

        foreach (str_split(strrev($number)) as $i => $digit) {
            $check = self::MULTIPLICATION[$check][self::PERMUTATION[$i % 8][(int) $digit]];
        }

        return $check;
    }

    public static function isValid(string $number): bool
    {
        return self::checksum($number) === 0;
    }

    public static function checkDigit(string $number): string
    {
        $checksum = self::checksum($number.'0') ?? 0;

        return (string) array_search(0, self::MULTIPLICATION[$checksum], true);
    }
}
