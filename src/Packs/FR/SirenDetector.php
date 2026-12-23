<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\FR;

use Ladumor\Veil\Checksums\Luhn;
use Ladumor\Veil\Detection\RegexDetector;

/**
 * SIREN (business identification number, also issued to sole traders):
 * 9 digits with a Luhn check, e.g. 732 829 320. A 1-in-10 check is weak for a
 * bare 9-digit number, so a context word is required.
 *
 * Source: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/fr/siren.py
 */
final class SirenDetector extends RegexDetector
{
    public function type(): string
    {
        return 'FR_SIREN';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])\d{3}([ .]?)\d{3}\1\d{3}(?![\w\-]|[.\/]\d)/u';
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
        return ['siren', 'n° siren', 'numéro siren', 'numero siren', 'rcs'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^\d{9}$/', $normalized) === 1 && $normalized !== '000000000' && Luhn::isValid($normalized);
    }
}
