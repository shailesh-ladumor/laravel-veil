<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\AU;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * Australian phone numbers: +61 / 0061 / 0 prefix, then 9 digits: a mobile
 * (0412 345 678) or a landline with area code 02, 03, 07 or 08
 * ((02) 9876 5432). Numbers with an international prefix, mobiles and
 * bracketed area codes score 0.7; other landlines 0.5 unless a context word
 * is near.
 *
 * Source: ACMA, Telecommunications Numbering Plan
 *         https://www.acma.gov.au/phone-numbers
 */
final class PhoneDetector extends RegexDetector
{
    public function type(): string
    {
        return 'AU_PHONE';
    }

    protected function pattern(): string
    {
        return '/(?<![\w+\-.\/(])(?:(?:\+61|0061)[ \-]?(?:\(0\)[ \-]?)?[2-478]|\(0[2378]\)|0[2-478])(?:[ \-]?\d){8}(?![\w\-]|[.\/]\d)/u';
    }

    protected function normalize(string $value): string
    {
        $value = str_replace('(0)', '', $value);
        $digits = (string) preg_replace('/\D+/', '', $value);

        return match (true) {
            str_starts_with($digits, '0061') => substr($digits, 4),
            str_starts_with($value, '+61') => substr($digits, 2),
            default => substr($digits, 1),
        };
    }

    protected function defaultContextWords(): array
    {
        return ['phone', 'ph', 'tel', 'telephone', 'mobile', 'mob', 'call', 'ring', 'text', 'sms', 'contact', 'whatsapp', 'landline'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^[2-478]\d{8}$/', $normalized) === 1;
    }

    protected function confidence(string $raw, bool $hasContext): float
    {
        if ($hasContext) {
            return 0.85;
        }

        $international = str_starts_with($raw, '+61') || str_starts_with($raw, '0061');

        return $international || str_starts_with($raw, '04') || str_starts_with($raw, '(') ? 0.7 : 0.5;
    }
}
