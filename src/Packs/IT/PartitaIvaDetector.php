<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\IT;

use Ladumor\Veil\Checksums\Luhn;
use Ladumor\Veil\Detection\RegexDetector;

/**
 * Partita IVA (VAT number): 11 digits with a Luhn check digit, e.g.
 * 12345678903, optionally prefixed with IT. Digits 8-10 are the tax office
 * (001-100, 120, 121, 888 or 999). Without the IT prefix a context word is
 * required.
 *
 * Source: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/it/iva.py
 */
final class PartitaIvaDetector extends RegexDetector
{
    public function type(): string
    {
        return 'IT_PARTITA_IVA';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])(?:IT ?)?\d{11}(?![\w\-]|[.\/]\d)/u';
    }

    protected function hasChecksum(): bool
    {
        return true;
    }

    protected function requiresContext(string $raw): bool
    {
        return ! str_starts_with($raw, 'IT');
    }

    protected function normalize(string $value): string
    {
        $value = parent::normalize($value);

        return str_starts_with($value, 'IT') ? substr($value, 2) : $value;
    }

    protected function defaultContextWords(): array
    {
        return ['partita iva', 'p.iva', 'p. iva', 'p.i.', 'piva', 'iva', 'vat', 'vat number', 'codice fiscale'];
    }

    protected function validate(string $normalized): bool
    {
        if (preg_match('/^\d{11}$/', $normalized) !== 1 || substr($normalized, 0, 7) === '0000000') {
            return false;
        }

        $office = (int) substr($normalized, 7, 3);

        return (($office >= 1 && $office <= 100) || in_array($office, [120, 121, 888, 999], true))
            && Luhn::isValid($normalized);
    }
}
