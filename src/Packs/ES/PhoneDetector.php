<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\ES;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * Spanish phone numbers: optional +34 / 0034, then 9 digits starting 6 or 7
 * (mobile) or 8 or 9 (landline), e.g. 612 345 678 or 91 123 45 67. There is
 * no national trunk 0, so numbers without +34 score 0.5 and need a context
 * word; numbers with it score 0.7. Freephone and premium numbers (80x, 90x)
 * are skipped.
 *
 * Source: CNMC, Plan nacional de numeración telefónica
 *         https://numeracionyoperadores.cnmc.es/numeracion
 */
final class PhoneDetector extends RegexDetector
{
    public function type(): string
    {
        return 'ES_PHONE';
    }

    protected function pattern(): string
    {
        return '/(?<![\w+\-.\/(])(?:(?:\+34|0034)[ \-.]?)?[6-9](?:[ \-.]?\d){8}(?![\w\-]|[.\/]\d)/u';
    }

    protected function normalize(string $value): string
    {
        $digits = (string) preg_replace('/\D+/', '', $value);

        return strlen($digits) > 9 ? substr($digits, -9) : $digits;
    }

    protected function defaultContextWords(): array
    {
        return ['teléfono', 'telefono', 'tel', 'tlf', 'tfno', 'móvil', 'movil', 'celular', 'fijo', 'llamar', 'llámame', 'llamame', 'contacto', 'whatsapp', 'phone', 'mobile'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^(?:6\d|7[1-4]|8[1-8]|9[1-8])\d{7}$/', $normalized) === 1;
    }

    protected function confidence(string $raw, bool $hasContext): float
    {
        if ($hasContext) {
            return 0.85;
        }

        return str_starts_with($raw, '+34') || str_starts_with($raw, '0034') ? 0.7 : 0.5;
    }
}
