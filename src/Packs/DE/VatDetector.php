<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\DE;

use Ladumor\Veil\Checksums\Iso7064Mod11_10;
use Ladumor\Veil\Detection\RegexDetector;

/**
 * Umsatzsteuer-Identifikationsnummer (USt-IdNr): "DE" + 9 digits, first not 0,
 * ISO 7064 Mod 11,10 check digit (the BZSt algorithm).
 *
 * Source: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/de/vat.py
 */
final class VatDetector extends RegexDetector
{
    public function type(): string
    {
        return 'DE_VAT';
    }

    protected function pattern(): string
    {
        return '/(?<![A-Za-z0-9])DE[ ]?[1-9]\d{2}(?:[ ]?\d{3}){2}(?![\w\-]|[.,\/]\d)/u';
    }

    protected function hasChecksum(): bool
    {
        return true;
    }

    protected function defaultContextWords(): array
    {
        return ['ust-idnr', 'ust-id', 'ustid', 'ust id', 'umsatzsteuer-identifikationsnummer', 'umsatzsteuer', 'vat', 'vat id', 'vat number'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^DE[1-9]\d{8}$/', $normalized) === 1 && Iso7064Mod11_10::isValid(substr($normalized, 2));
    }
}
