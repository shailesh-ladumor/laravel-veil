<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\GB;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * UK phone numbers: +44 / 0044 / 0 prefix, then a mobile (07…, 10 digits) or a
 * geographic or non-geographic number (01…, 02…, 03…). Numbers with an
 * international prefix or mobiles score 0.7; other national numbers 0.5
 * unless a context word is near.
 *
 * Source: Ofcom, National Telephone Numbering Plan
 *         https://www.ofcom.org.uk/phones-and-broadband/phone-numbers/numbering
 */
final class PhoneDetector extends RegexDetector
{
    public function type(): string
    {
        return 'GB_PHONE';
    }

    protected function pattern(): string
    {
        return '/(?<![\w+\-.\/(])(?:(?:\+44|0044)[ \-]?(?:\(0\)[ \-]?)?[1237]\d(?:[ \-]?\d){7,8}|\(0[1237]\d{1,3}\)[ \-]?\d{3,4}[ \-]?\d{3,4}|0[1237]\d(?:[ \-]?\d){7,8})(?![\w\-]|[.\/]\d)/u';
    }

    protected function normalize(string $value): string
    {
        $value = str_replace('(0)', '', $value);
        $digits = (string) preg_replace('/\D+/', '', $value);

        return match (true) {
            str_starts_with($digits, '0044') => substr($digits, 4),
            str_starts_with($value, '+44') => substr($digits, 2),
            default => substr($digits, 1),
        };
    }

    protected function defaultContextWords(): array
    {
        return ['phone', 'tel', 'telephone', 'mobile', 'mob', 'call', 'ring', 'text', 'sms', 'contact', 'whatsapp', 'landline'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^(?:[237]\d{9}|1\d{8,9})$/', $normalized) === 1;
    }

    protected function confidence(string $raw, bool $hasContext): float
    {
        if ($hasContext) {
            return 0.85;
        }

        $international = str_starts_with($raw, '+44') || str_starts_with($raw, '0044');

        return $international || str_starts_with($raw, '07') || str_starts_with($raw, '(') ? 0.7 : 0.5;
    }
}
