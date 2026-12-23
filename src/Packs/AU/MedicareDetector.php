<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\AU;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * Medicare card number: 10 digits, written 2123 45670 1, optionally followed by
 * the 1-digit individual reference number (IRN). The first digit is 2-6 and the
 * 9th is a check digit over the first eight (weights 1, 3, 7, 9). A context word
 * such as "Medicare" is required.
 *
 * Source: Services Australia, Medicare card number format (as used by the
 *         Healthcare Identifiers Service and practice software)
 */
final class MedicareDetector extends RegexDetector
{
    private const WEIGHTS = [1, 3, 7, 9, 1, 3, 7, 9];

    public function type(): string
    {
        return 'AU_MEDICARE';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])[2-6]\d{3}([ \-]?)\d{5}\1\d(?:[ \/\-]?[1-9])?(?![\w\-]|[.\/]\d)/u';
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
        return ['medicare', 'medicare card', 'medicare number', 'medicare no'];
    }

    protected function validate(string $normalized): bool
    {
        if (preg_match('/^[2-6]\d{9}[1-9]?$/', $normalized) !== 1) {
            return false;
        }

        $sum = 0;

        foreach (str_split(substr($normalized, 0, 8)) as $i => $digit) {
            $sum += (int) $digit * self::WEIGHTS[$i];
        }

        return (int) $normalized[8] === $sum % 10;
    }
}
