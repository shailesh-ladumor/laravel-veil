<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\ID;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * Indonesian mobile numbers: +62 / 0062 / 0 prefix, then 8 and 8 to 11 more
 * digits, e.g. +62 812-3456-7890 or 0812 3456 7890. Landlines are not detected.
 *
 * Source: Kominfo, Rencana Dasar Teknis penomoran (mobile prefixes 08xx)
 */
final class PhoneDetector extends RegexDetector
{
    public function type(): string
    {
        return 'ID_PHONE';
    }

    protected function pattern(): string
    {
        return '/(?<![\w+\-.\/(])(?:(?:\+62|0062)[ \-]?|0)8[1-9]\d(?:[ \-]?\d){6,9}(?![\w\-]|[.\/]\d)/u';
    }

    protected function normalize(string $value): string
    {
        $digits = (string) preg_replace('/\D+/', '', $value);

        return match (true) {
            str_starts_with($digits, '0062') => substr($digits, 4),
            str_starts_with($value, '+62') => substr($digits, 2),
            default => substr($digits, 1),
        };
    }

    protected function defaultContextWords(): array
    {
        return ['telepon', 'telp', 'tlp', 'hp', 'no hp', 'nomor hp', 'ponsel', 'handphone', 'wa', 'whatsapp', 'hubungi', 'kontak', 'phone', 'mobile'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^8[1-9]\d{7,10}$/', $normalized) === 1;
    }

    protected function confidence(string $raw, bool $hasContext): float
    {
        return $hasContext ? 0.85 : 0.7;
    }
}
