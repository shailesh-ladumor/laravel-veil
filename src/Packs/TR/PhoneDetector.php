<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\TR;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * Turkish phone numbers: +90 / 0090 / 0 prefix, then a 3-digit area or mobile
 * code and 7 digits, e.g. 0532 123 45 67 or (0212) 123 45 67. Numbers with an
 * international prefix and mobiles (05…) score 0.7; landlines 0.5 unless a
 * context word is near.
 *
 * Source: BTK, Ulusal Numaralandırma Planı
 *         https://www.btk.gov.tr/numaralandirma
 */
final class PhoneDetector extends RegexDetector
{
    public function type(): string
    {
        return 'TR_PHONE';
    }

    protected function pattern(): string
    {
        return '/(?<![\w+\-.\/(])(?:(?:(?:\+90|0090)[ \-]?|0[ \-]?)(?:\(\d{3}\)|\d{3})|\(0\d{3}\))[ \-]?\d{3}[ \-]?\d{2}[ \-]?\d{2}(?![\w\-]|[.\/]\d)/u';
    }

    protected function normalize(string $value): string
    {
        $digits = (string) preg_replace('/\D+/', '', $value);

        return match (true) {
            str_starts_with($digits, '0090') => substr($digits, 4),
            str_starts_with($value, '+90') => substr($digits, 2),
            default => substr($digits, 1),
        };
    }

    protected function defaultContextWords(): array
    {
        return ['telefon', 'tel', 'cep', 'cep telefonu', 'gsm', 'numara', 'numarası', 'numarasi', 'ara', 'arayın', 'arayin', 'iletişim', 'iletisim', 'whatsapp', 'phone', 'mobile'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^(?:[2-5]\d{2}|850)\d{7}$/', $normalized) === 1;
    }

    protected function confidence(string $raw, bool $hasContext): float
    {
        if ($hasContext) {
            return 0.85;
        }

        $international = str_starts_with($raw, '+90') || str_starts_with($raw, '0090');
        $mobile = preg_match('/^(?:0[ \-]?\(?|\(0)5/', $raw) === 1;

        return $international || $mobile ? 0.7 : 0.5;
    }
}
