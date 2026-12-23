<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\GB;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * Unique Taxpayer Reference: 10 digits (sometimes written 12345 67890 or with a
 * trailing K). The first digit is a check digit over the other nine.
 * A context word is required, as a 1-in-11 check is too weak for bare numbers.
 *
 * Source: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/gb/utr.py
 */
final class UtrDetector extends RegexDetector
{
    private const WEIGHTS = [6, 7, 8, 9, 10, 5, 4, 3, 2];

    public function type(): string
    {
        return 'GB_UTR';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])\d{5} ?\d{5}K?(?![\w\-]|[.\/]\d)/u';
    }

    protected function normalize(string $value): string
    {
        return rtrim(parent::normalize($value), 'K');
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
        return ['utr', 'unique taxpayer reference', 'taxpayer reference', 'self assessment', 'tax reference', 'hmrc'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^\d{10}$/', $normalized) === 1 && $normalized[0] === self::checkDigit(substr($normalized, 1));
    }

    /**
     * The check digit (first digit) for the last nine digits.
     */
    public static function checkDigit(string $nineDigits): string
    {
        $sum = 0;

        foreach (str_split($nineDigits) as $i => $digit) {
            $sum += (int) $digit * self::WEIGHTS[$i];
        }

        return '21987654321'[$sum % 11];
    }
}
