<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\NL;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * Dutch phone numbers: +31 / 0031 / 0 prefix, then 9 digits: a mobile
 * (06-12345678), a geographic number (020-123 4567) or a 084/085/087/088
 * number. Freephone and premium numbers (0800, 090x) are skipped. Numbers
 * with an international prefix and mobiles score 0.7; other national numbers
 * 0.5 unless a context word is near.
 *
 * Source: ACM, Nummerplan
 *         https://www.acm.nl/nl/telecom/telefoonnummers
 */
final class PhoneDetector extends RegexDetector
{
    public function type(): string
    {
        return 'NL_PHONE';
    }

    protected function pattern(): string
    {
        return '/(?<![\w+\-.\/(])(?:(?:\+31|0031)[ \-]?(?:\(0\)[ \-]?)?|0)[1-9](?:[ \-]?\d){8}(?![\w\-]|[.\/]\d)/u';
    }

    protected function normalize(string $value): string
    {
        $value = str_replace('(0)', '', $value);
        $digits = (string) preg_replace('/\D+/', '', $value);

        return match (true) {
            str_starts_with($digits, '0031') => substr($digits, 4),
            str_starts_with($value, '+31') => substr($digits, 2),
            default => substr($digits, 1),
        };
    }

    protected function defaultContextWords(): array
    {
        return ['telefoon', 'telefoonnummer', 'tel', 'mobiel', 'mobiele nummer', 'gsm', 'bellen', 'bel', 'whatsapp', 'contact', 'phone', 'mobile'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^(?:[1-57]\d|6[1-58]|8[4578])\d{7}$/', $normalized) === 1;
    }

    protected function confidence(string $raw, bool $hasContext): float
    {
        if ($hasContext) {
            return 0.85;
        }

        $international = str_starts_with($raw, '+31') || str_starts_with($raw, '0031');

        return $international || str_starts_with($raw, '06') ? 0.7 : 0.5;
    }
}
