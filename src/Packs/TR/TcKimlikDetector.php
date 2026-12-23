<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\TR;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * T.C. Kimlik No (Turkish identity number): 11 digits, the first not 0, with
 * two check digits: the 10th is (7 × the odd-placed digits − the even-placed
 * digits) mod 10, the 11th the sum of the first ten mod 10.
 *
 * Source: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/tr/tckimlik.py
 */
final class TcKimlikDetector extends RegexDetector
{
    public function type(): string
    {
        return 'TR_TCKN';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])[1-9]\d{10}(?![\w\-]|[.\/]\d)/u';
    }

    protected function hasChecksum(): bool
    {
        return true;
    }

    protected function defaultContextWords(): array
    {
        return ['tc kimlik', 't.c. kimlik', 'tc kimlik no', 'kimlik no', 'kimlik numarası', 'kimlik numarasi', 'tckn', 'tc no', 't.c. no', 'nüfus', 'turkish id'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^[1-9]\d{10}$/', $normalized) === 1
            && substr($normalized, 9) === self::checkDigits(substr($normalized, 0, 9));
    }

    /**
     * The two check digits for the first nine digits.
     */
    public static function checkDigits(string $nineDigits): string
    {
        $odd = 0;
        $even = 0;

        foreach (str_split($nineDigits) as $i => $digit) {
            $i % 2 === 0 ? $odd += (int) $digit : $even += (int) $digit;
        }

        $tenth = ((7 * $odd - $even) % 10 + 10) % 10;
        $eleventh = ($odd + $even + $tenth) % 10;

        return $tenth.$eleventh;
    }
}
