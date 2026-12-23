<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\FR;

use Ladumor\Veil\Checksums\Luhn;
use Ladumor\Veil\Detection\RegexDetector;

/**
 * SIRET (establishment number): the 9-digit SIREN plus a 5-digit NIC, e.g.
 * 732 829 320 00074. Both the SIREN and the whole number pass Luhn, except
 * La Poste (SIREN 356000000), whose digit sum is a multiple of 5. A context
 * word is required, as 14-digit Luhn numbers include card numbers.
 *
 * Source: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/fr/siret.py
 */
final class SiretDetector extends RegexDetector
{
    public function type(): string
    {
        return 'FR_SIRET';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])\d{3}([ .]?)\d{3}\1\d{3}\1\d{5}(?![\w\-]|[.\/]\d)/u';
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
        return ['siret', 'n° siret', 'numéro siret', 'numero siret'];
    }

    protected function validate(string $normalized): bool
    {
        if (preg_match('/^\d{14}$/', $normalized) !== 1 || $normalized === str_repeat('0', 14)) {
            return false;
        }

        $siren = substr($normalized, 0, 9);

        if ($siren === '356000000') {
            return array_sum(str_split($normalized)) % 5 === 0;
        }

        return Luhn::isValid($siren) && Luhn::isValid($normalized);
    }
}
