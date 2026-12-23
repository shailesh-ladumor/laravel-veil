<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\AU;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * Tax File Number: 9 digits whose weighted sum (1, 4, 3, 7, 5, 8, 6, 9, 10) is a
 * multiple of 11, e.g. 123 456 782. Older 8-digit TFNs are not detected. A
 * 1-in-11 check is weak for a bare 9-digit number, so a context word is required.
 *
 * Source: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/au/tfn.py
 */
final class TfnDetector extends RegexDetector
{
    private const WEIGHTS = [1, 4, 3, 7, 5, 8, 6, 9, 10];

    public function type(): string
    {
        return 'AU_TFN';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])\d{3}([ \-]?)\d{3}\1\d{3}(?![\w\-]|[.\/]\d)/u';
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
        return ['tfn', 'tax file number', 'tax file no', 'tax file'];
    }

    protected function validate(string $normalized): bool
    {
        if (preg_match('/^\d{9}$/', $normalized) !== 1 || $normalized === '000000000') {
            return false;
        }

        $sum = 0;

        foreach (str_split($normalized) as $i => $digit) {
            $sum += (int) $digit * self::WEIGHTS[$i];
        }

        return $sum % 11 === 0;
    }
}
