<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\MX;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * Mexican phone numbers: optional +52 / 0052 (and the old mobile "1"), then
 * 10 digits, e.g. +52 55 1234 5678. Numbers with +52 score 0.7; national
 * numbers 0.5 unless a context word is near, because 10 digits alone look
 * like many other numbers.
 *
 * Source: IFT, Plan técnico fundamental de numeración
 *         https://www.ift.org.mx/industria/numeracion
 */
final class PhoneDetector extends RegexDetector
{
    public function type(): string
    {
        return 'MX_PHONE';
    }

    protected function pattern(): string
    {
        return '/(?<![\w+\-.\/(])(?:(?:\+52|0052)[ \-]?(?:1[ \-]?)?)?(?:\(\d{2,3}\)[ \-]?|\d{2,3}[ \-]?)\d{3,4}[ \-]?\d{4}(?![\w\-]|[.\/]\d)/u';
    }

    protected function normalize(string $value): string
    {
        $digits = (string) preg_replace('/\D+/', '', $value);

        if (str_starts_with($digits, '0052')) {
            $digits = substr($digits, 4);
        } elseif (str_starts_with($value, '+52')) {
            $digits = substr($digits, 2);
        }

        return strlen($digits) === 11 && $digits[0] === '1' ? substr($digits, 1) : $digits;
    }

    protected function defaultContextWords(): array
    {
        return ['teléfono', 'telefono', 'tel', 'celular', 'cel', 'móvil', 'movil', 'whatsapp', 'llamar', 'llámame', 'llamame', 'contacto', 'phone', 'mobile'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^[1-9]\d{9}$/', $normalized) === 1;
    }

    protected function confidence(string $raw, bool $hasContext): float
    {
        if ($hasContext) {
            return 0.85;
        }

        return str_starts_with($raw, '+52') || str_starts_with($raw, '0052') ? 0.7 : 0.5;
    }
}
