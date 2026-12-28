<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\IT;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * Italian phone numbers: optional +39 / 0039, then a mobile (3xx, 9-10 digits)
 * or a landline that keeps its leading 0 (06 1234 5678). Numbers with +39
 * score 0.7, national numbers written with separators 0.6, and a bare run of
 * digits 0.5 unless a context word is near.
 *
 * Source: AGCOM, Piano di numerazione nazionale
 *         https://www.agcom.it/piano-di-numerazione
 */
final class PhoneDetector extends RegexDetector
{
    public function type(): string
    {
        return 'IT_PHONE';
    }

    protected function pattern(): string
    {
        return '/(?<![\w+\-.\/(])(?:(?:\+39|0039)[ \-.]?)?(?:3\d{2}|0\d{1,3})(?:[ \-.]?\d){5,8}(?![\w\-]|[.\/]\d)/u';
    }

    protected function normalize(string $value): string
    {
        $digits = (string) preg_replace('/\D+/', '', $value);

        return match (true) {
            str_starts_with($digits, '0039') => substr($digits, 4),
            str_starts_with($value, '+39') => substr($digits, 2),
            default => $digits,
        };
    }

    protected function defaultContextWords(): array
    {
        return ['telefono', 'tel', 'cellulare', 'cell', 'numero', 'fisso', 'chiamare', 'chiamami', 'contatto', 'whatsapp', 'phone', 'mobile'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^(?:3\d{8,9}|0\d{5,10})$/', $normalized) === 1;
    }

    protected function confidence(string $raw, bool $hasContext): float
    {
        if ($hasContext) {
            return 0.85;
        }

        if (str_starts_with($raw, '+39') || str_starts_with($raw, '0039')) {
            return 0.7;
        }

        return ctype_digit($raw) ? 0.5 : 0.6;
    }
}
