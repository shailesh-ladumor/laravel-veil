<?php

declare(strict_types=1);

namespace Ladumor\Veil\Detectors\Global;

use Ladumor\Veil\Checksums\Mod97;
use Ladumor\Veil\Detection\RegexDetector;

/**
 * International Bank Account Numbers: country code, 2 check digits, BBAN,
 * per-country length, ISO 7064 Mod 97-10 = 1.
 *
 * Sources: ISO 13616-1:2020; SWIFT IBAN Registry;
 *          https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/iban.py
 *          https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/iban.dat
 */
final class IbanDetector extends RegexDetector
{
    /**
     * Total IBAN length per country (SWIFT IBAN Registry).
     */
    public const LENGTHS = [
        'AD' => 24, 'AE' => 23, 'AL' => 28, 'AT' => 20, 'AZ' => 28, 'BA' => 20, 'BE' => 16,
        'BG' => 22, 'BH' => 22, 'BI' => 27, 'BR' => 29, 'BY' => 28, 'CH' => 21, 'CR' => 22,
        'CY' => 28, 'CZ' => 24, 'DE' => 22, 'DJ' => 27, 'DK' => 18, 'DO' => 28, 'EE' => 20,
        'EG' => 29, 'ES' => 24, 'FI' => 18, 'FK' => 18, 'FO' => 18, 'FR' => 27, 'GB' => 22,
        'GE' => 22, 'GI' => 23, 'GL' => 18, 'GR' => 27, 'GT' => 28, 'HN' => 28, 'HR' => 21,
        'HU' => 28, 'IE' => 22, 'IL' => 23, 'IQ' => 23, 'IS' => 26, 'IT' => 27, 'JO' => 30,
        'KW' => 30, 'KZ' => 20, 'LB' => 28, 'LC' => 32, 'LI' => 21, 'LT' => 20, 'LU' => 20,
        'LV' => 21, 'LY' => 25, 'MC' => 27, 'MD' => 24, 'ME' => 22, 'MK' => 19, 'MN' => 20,
        'MR' => 27, 'MT' => 31, 'MU' => 30, 'NI' => 28, 'NL' => 18, 'NO' => 15, 'OM' => 23,
        'PK' => 24, 'PL' => 28, 'PS' => 29, 'PT' => 25, 'QA' => 29, 'RO' => 24, 'RS' => 22,
        'RU' => 33, 'SA' => 24, 'SC' => 31, 'SD' => 18, 'SE' => 24, 'SI' => 19, 'SK' => 24,
        'SM' => 27, 'SO' => 23, 'ST' => 25, 'SV' => 28, 'TL' => 23, 'TN' => 24, 'TR' => 26,
        'UA' => 29, 'VA' => 22, 'VG' => 24, 'XK' => 20, 'YE' => 30,
    ];

    public function type(): string
    {
        return 'IBAN';
    }

    protected function pattern(): string
    {
        return '/(?<![A-Za-z0-9])[A-Z]{2}\d{2}(?:[ \-]?[A-Za-z0-9]){10,30}/u';
    }

    protected function hasChecksum(): bool
    {
        return true;
    }

    /**
     * @return list<string>
     */
    protected function defaultContextWords(): array
    {
        return ['iban', 'account', 'bank account', 'konto', 'kontonummer', 'bankverbindung', 'खाता'];
    }

    /**
     * Cut the greedy match at the country's IBAN length.
     */
    protected function extract(string $raw): ?string
    {
        $length = self::LENGTHS[substr($raw, 0, 2)] ?? null;

        if ($length === null) {
            return null;
        }

        $count = 0;
        $bytes = strlen($raw);

        for ($i = 0; $i < $bytes; $i++) {
            if (ctype_alnum($raw[$i])) {
                $count++;
            }

            if ($count === $length) {
                $next = $raw[$i + 1] ?? '';

                // The value continues without a separator: not an IBAN of this length.
                return ctype_alnum($next) ? null : substr($raw, 0, $i + 1);
            }
        }

        return null;
    }

    protected function validate(string $normalized): bool
    {
        $country = substr($normalized, 0, 2);

        return isset(self::LENGTHS[$country])
            && strlen($normalized) === self::LENGTHS[$country]
            && ctype_alnum($normalized)
            && Mod97::isValid(substr($normalized, 4).substr($normalized, 0, 4));
    }
}
