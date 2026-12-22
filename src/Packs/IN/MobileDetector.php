<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\IN;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * Indian mobile numbers: optional +91 / 91 / 0 prefix, then 10 digits starting 6-9.
 *
 * A bare 10-digit number (no prefix, no grouping) scores 0.5, below the default
 * threshold, so order and invoice numbers are not caught unless a context word is near.
 *
 * Source: TRAI / DoT National Numbering Plan 2003 (mobile series 6, 7, 8, 9).
 */
final class MobileDetector extends RegexDetector
{
    public function type(): string
    {
        return 'IN_MOBILE';
    }

    protected function pattern(): string
    {
        return '/(?<![\w+\-.\/])(?:(?:\+|00)91[ \-]?|91[ \-]|0)?[6-9]\d{2}(?:[ \-]?\d{2}[ \-]?\d{5}|[ \-]\d{3}[ \-]\d{4})(?![\w\-]|[.\/]\d)/u';
    }

    protected function normalize(string $value): string
    {
        $digits = (string) preg_replace('/\D+/', '', $value);

        return match (true) {
            strlen($digits) === 14 && str_starts_with($digits, '0091') => substr($digits, 4),
            strlen($digits) === 12 && str_starts_with($digits, '91') => substr($digits, 2),
            strlen($digits) === 11 && str_starts_with($digits, '0') => substr($digits, 1),
            default => $digits,
        };
    }

    protected function defaultContextWords(): array
    {
        return ['mobile', 'mob', 'phone', 'ph', 'cell', 'contact', 'call', 'whatsapp', 'sms', 'tel', 'मोबाइल', 'फ़ोन', 'फोन', 'संपर्क'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^[6-9]\d{9}$/', $normalized) === 1;
    }

    protected function confidence(string $raw, bool $hasContext): float
    {
        if ($hasContext) {
            return 0.85;
        }

        return ctype_digit($raw) && strlen($raw) === 10 ? 0.5 : 0.7;
    }
}
