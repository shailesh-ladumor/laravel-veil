<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\FR;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * NIR (numéro de sécurité sociale, the "numéro INSEE" on the carte Vitale):
 * 13 characters and a 2-digit key, e.g. 2 95 10 99 126 111 93. The key is
 * 97 minus the number mod 97; Corsican departments 2A and 2B count as 19 and 18.
 *
 * Source: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/fr/nir.py
 */
final class NirDetector extends RegexDetector
{
    public function type(): string
    {
        return 'FR_NIR';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])[1-478] ?\d{2} ?\d{2} ?(?:\d{2}|2[AB]) ?\d{3} ?\d{3} ?\d{2}(?![\w\-]|[.\/]\d)/u';
    }

    protected function hasChecksum(): bool
    {
        return true;
    }

    protected function defaultContextWords(): array
    {
        return ['nir', 'numéro de sécurité sociale', 'numero de securite sociale', 'sécurité sociale', 'securite sociale', 'sécu', 'insee', 'numéro insee', 'carte vitale', 'n° ss', 'social security'];
    }

    protected function validate(string $normalized): bool
    {
        if (preg_match('/^[1-478]\d{4}(?:\d{2}|2[AB])\d{8}$/', $normalized) !== 1) {
            return false;
        }

        return substr($normalized, 13) === self::key(substr($normalized, 0, 13));
    }

    /**
     * The 2-digit key for the first 13 characters.
     */
    public static function key(string $number): string
    {
        $number = str_replace(['2A', '2B'], ['19', '18'], $number);

        return sprintf('%02d', 97 - (int) $number % 97);
    }
}
