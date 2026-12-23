<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\TR;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * VKN (Vergi Kimlik Numarası, tax identification number): 10 digits, the last a
 * check digit. A 1-in-10 check is weak for a bare 10-digit number, so a context
 * word is required.
 *
 * Source: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/tr/vkn.py
 */
final class VknDetector extends RegexDetector
{
    public function type(): string
    {
        return 'TR_VKN';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])\d{10}(?![\w\-]|[.\/]\d)/u';
    }

    protected function hasChecksum(): bool
    {
        return true;
    }

    protected function requiresContext(string $raw): bool
    {
        return true;
    }

    protected function defaultContextWords(): array
    {
        return ['vkn', 'vergi kimlik', 'vergi kimlik no', 'vergi no', 'vergi numarası', 'vergi numarasi', 'tax id', 'tax number'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^\d{10}$/', $normalized) === 1
            && $normalized !== '0000000000'
            && $normalized[9] === self::checkDigit(substr($normalized, 0, 9));
    }

    /**
     * The check digit for the first nine digits.
     */
    public static function checkDigit(string $nineDigits): string
    {
        $sum = 0;

        foreach (str_split(strrev($nineDigits)) as $index => $digit) {
            $i = $index + 1;
            $c1 = ((int) $digit + $i) % 10;

            if ($c1 !== 0) {
                $c2 = ($c1 * 2 ** $i) % 9;
                $sum += $c2 === 0 ? 9 : $c2;
            }
        }

        return (string) ((10 - $sum % 10) % 10);
    }
}
