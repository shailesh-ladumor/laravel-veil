<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\BR;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * Brazilian phone numbers: optional +55 / 0055, a two-digit area code (DDD,
 * optionally in brackets or after a trunk 0), then a mobile (9 + 8 digits) or a
 * landline (8 digits starting 2-5). Formatted numbers score 0.7; a bare run of
 * digits 0.5 unless a context word is near.
 *
 * Source: Anatel, Plano de Numeração (https://www.gov.br/anatel/pt-br/regulado/numeracao)
 */
final class PhoneDetector extends RegexDetector
{
    public function type(): string
    {
        return 'BR_PHONE';
    }

    protected function pattern(): string
    {
        return '/(?<![\w+\-.\/(])(?:(?:\+55|0055)[ \-]?)?(?:\(0?[1-9]{2}\)|0?[1-9]{2})[ \-]?(?:9\d{4}|[2-5]\d{3})[ \-]?\d{4}(?![\w\-]|[.\/]\d)/u';
    }

    protected function normalize(string $value): string
    {
        $digits = (string) preg_replace('/\D+/', '', $value);

        $digits = match (true) {
            str_starts_with($digits, '0055') => substr($digits, 4),
            str_starts_with($value, '+55') => substr($digits, 2),
            default => $digits,
        };

        return strlen($digits) > 10 && $digits[0] === '0' ? substr($digits, 1) : $digits;
    }

    protected function defaultContextWords(): array
    {
        return ['telefone', 'tel', 'fone', 'celular', 'cel', 'whatsapp', 'zap', 'contato', 'ligar', 'ligue', 'phone', 'mobile'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^[1-9]{2}(?:9\d{8}|[2-5]\d{7})$/', $normalized) === 1;
    }

    protected function confidence(string $raw, bool $hasContext): float
    {
        if ($hasContext) {
            return 0.85;
        }

        return ctype_digit($raw) ? 0.5 : 0.7;
    }
}
