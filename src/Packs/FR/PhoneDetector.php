<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\FR;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * French phone numbers: +33 / 0033 / 0 prefix, then 9 digits, usually written
 * in pairs with one kind of separator (06 12 34 56 78). Premium and special numbers (08…) are skipped.
 * Numbers with an international prefix, mobiles (06, 07) and numbers written
 * with separators score 0.7; a bare run of landline digits 0.5 unless a
 * context word is near.
 *
 * Source: Arcep, Plan national de numérotation
 *         https://www.arcep.fr/la-regulation/grands-dossiers-reseaux-mobiles/la-numerotation.html
 */
final class PhoneDetector extends RegexDetector
{
    public function type(): string
    {
        return 'FR_PHONE';
    }

    protected function pattern(): string
    {
        return '/(?<![\w+\-.\/(])(?:(?:\+33|0033)[ \-.]?(?:\(0\)[ \-.]?)?|0)[1-79]([ \-.]?)\d{2}(?:\1\d{2}){3}(?![\w\-]|[.\/]\d)/u';
    }

    protected function normalize(string $value): string
    {
        $value = str_replace('(0)', '', $value);
        $digits = (string) preg_replace('/\D+/', '', $value);

        return match (true) {
            str_starts_with($digits, '0033') => substr($digits, 4),
            str_starts_with($value, '+33') => substr($digits, 2),
            default => substr($digits, 1),
        };
    }

    protected function defaultContextWords(): array
    {
        return ['téléphone', 'telephone', 'tél', 'tel', 'portable', 'mobile', 'fixe', 'numéro', 'numero', 'appeler', 'appelez', 'joindre', 'contact', 'whatsapp', 'phone'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^[1-79]\d{8}$/', $normalized) === 1;
    }

    protected function confidence(string $raw, bool $hasContext): float
    {
        if ($hasContext) {
            return 0.85;
        }

        $international = str_starts_with($raw, '+33') || str_starts_with($raw, '0033');
        $mobile = str_starts_with($raw, '06') || str_starts_with($raw, '07');

        return $international || $mobile || ! ctype_digit($raw) ? 0.7 : 0.5;
    }
}
