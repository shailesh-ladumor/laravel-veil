<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\DE;

use Ladumor\Veil\Checksums\Iso7064Mod11_10;
use Ladumor\Veil\Detection\RegexDetector;

/**
 * Steuerliche Identifikationsnummer (IdNr): 11 digits, first not 0; in the first
 * 10 digits exactly one digit appears two or three times and every other digit
 * at most once; ISO 7064 Mod 11,10 check digit.
 *
 * Source: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/de/idnr.py
 */
final class TaxIdDetector extends RegexDetector
{
    public function type(): string
    {
        return 'DE_TAX_ID';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/,])[1-9]\d(?:[ \/]?\d{3}){3}(?![\w\-]|[.,\/]\d)/u';
    }

    protected function hasChecksum(): bool
    {
        return true;
    }

    protected function defaultContextWords(): array
    {
        return ['steuer-id', 'steuerid', 'steuer-idnr', 'steuer id', 'idnr', 'steueridentifikationsnummer', 'identifikationsnummer', 'steuerliche identifikationsnummer', 'tax id', 'tin'];
    }

    protected function validate(string $normalized): bool
    {
        if (preg_match('/^[1-9]\d{10}$/', $normalized) !== 1) {
            return false;
        }

        $repeated = array_values(array_filter(count_chars(substr($normalized, 0, 10), 1), static fn (int $count): bool => $count > 1));

        return count($repeated) === 1
            && in_array($repeated[0], [2, 3], true)
            && Iso7064Mod11_10::isValid($normalized);
    }
}
