<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\NL;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * BSN (Burgerservicenummer, citizen service number): 9 digits passing the
 * "11-proef", e.g. 1234.56.782. A 1-in-11 check is weak for a bare 9-digit
 * number, so a context word is required.
 *
 * Source: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/nl/bsn.py
 */
final class BsnDetector extends RegexDetector
{
    public function type(): string
    {
        return 'NL_BSN';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])(?:\d{4}\.\d{2}\.\d{3}|\d{3} \d{3} \d{3}|\d{9})(?![\w\-]|[.\/]\d)/u';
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
        return ['bsn', 'burgerservicenummer', 'burger service nummer', 'sofinummer', 'sofi-nummer', 'citizen service number'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^\d{9}$/', $normalized) === 1 && (int) $normalized > 0 && self::checksum($normalized) === 0;
    }

    /**
     * The 11-proof: the first eight digits weighted 9..2, minus the last digit, mod 11.
     */
    public static function checksum(string $number): int
    {
        $sum = -(int) $number[8];

        foreach (str_split(substr($number, 0, 8)) as $i => $digit) {
            $sum += (9 - $i) * (int) $digit;
        }

        return (($sum % 11) + 11) % 11;
    }
}
