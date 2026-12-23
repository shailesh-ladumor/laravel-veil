<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\ID;

use Ladumor\Veil\Checksums\Luhn;
use Ladumor\Veil\Detection\RegexDetector;

/**
 * NPWP (Nomor Pokok Wajib Pajak, tax number): 15 digits written
 * 01.234.567.8-901.000, the 9th digit a Luhn check over the first eight. Since
 * 2024 it is also written as 16 digits with a leading 0. Individuals now use
 * their NIK as NPWP; that form is found by the NIK detector.
 *
 * A number written without dots needs a context word, as a Luhn check over
 * part of the number is weak.
 *
 * Source: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/id/npwp.py
 */
final class NpwpDetector extends RegexDetector
{
    public function type(): string
    {
        return 'ID_NPWP';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])(?:0\d{15}|\d{2}\.?\d{3}\.?\d{3}\.?\d[.\-]?\d{3}\.?\d{3})(?![\w\-]|[.\/]\d)/u';
    }

    protected function hasChecksum(): bool
    {
        return true;
    }

    protected function requiresContext(string $raw): bool
    {
        return ! str_contains($raw, '.');
    }

    protected function defaultContextWords(): array
    {
        return ['npwp', 'nomor pokok wajib pajak', 'wajib pajak', 'nomor pajak'];
    }

    protected function validate(string $normalized): bool
    {
        if (preg_match('/^0?(\d{15})$/', $normalized, $parts) !== 1) {
            return false;
        }

        $number = $parts[1];

        return $number !== str_repeat('0', 15) && Luhn::isValid(substr($number, 0, 9));
    }
}
