<?php

declare(strict_types=1);

namespace Ladumor\Veil\Detectors\Global;

use Ladumor\Veil\Checksums\Luhn;
use Ladumor\Veil\Detection\RegexDetector;

/**
 * Payment card numbers (PAN): 12-19 digits, Luhn, known IIN ranges.
 *
 * Sources: ISO/IEC 7812-1 (Luhn, IIN);
 *          https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/luhn.py
 *          IIN ranges as published by the card schemes (Visa, Mastercard, Amex,
 *          Discover, JCB, Diners, UnionPay, Maestro, RuPay, Mir).
 */
final class CreditCardDetector extends RegexDetector
{
    /**
     * [first prefix, last prefix, min length, max length]. Prefixes compared on equal length.
     */
    private const RANGES = [
        ['4', '4', 13, 19],             // Visa
        ['51', '55', 16, 16],           // Mastercard
        ['2221', '2720', 16, 16],       // Mastercard 2-series
        ['34', '34', 15, 15],           // American Express
        ['37', '37', 15, 15],           // American Express
        ['300', '305', 14, 19],         // Diners Club International
        ['36', '36', 14, 19],           // Diners Club International
        ['38', '39', 16, 19],           // Diners Club / Discover
        ['6011', '6011', 16, 19],       // Discover
        ['644', '649', 16, 19],         // Discover
        ['65', '65', 16, 19],           // Discover / RuPay
        ['3528', '3589', 16, 19],       // JCB
        ['62', '62', 16, 19],           // UnionPay
        ['2200', '2204', 16, 19],       // Mir
        ['60', '60', 16, 16],           // RuPay
        ['81', '82', 16, 16],           // RuPay
        ['508', '508', 16, 16],         // RuPay
        ['50', '50', 12, 19],           // Maestro
        ['56', '69', 12, 19],           // Maestro
    ];

    public function type(): string
    {
        return 'CREDIT_CARD';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])\d(?:[ \-]?\d){11,18}(?![\w\-]|[.\/]\d)/u';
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
        return ['card', 'credit card', 'debit card', 'card number', 'cc', 'visa', 'mastercard', 'amex', 'rupay', 'kreditkarte', 'karte', 'कार्ड'];
    }

    protected function validate(string $normalized): bool
    {
        $length = strlen($normalized);

        if (! ctype_digit($normalized) || $length < 12 || $length > 19 || ! Luhn::isValid($normalized)) {
            return false;
        }

        foreach (self::RANGES as [$first, $last, $min, $max]) {
            $prefix = substr($normalized, 0, strlen($first));

            if ($length >= $min && $length <= $max && $prefix >= $first && $prefix <= $last) {
                return true;
            }
        }

        return false;
    }
}
