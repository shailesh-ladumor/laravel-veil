<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\DE;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * German phone numbers: +49 / 0049 / 0 prefix, national number of 6-11 digits
 * not starting with 0. Numbers with an international prefix or a mobile prefix
 * (015x, 016x, 017x) score 0.7; other national numbers 0.5 unless a context word is near.
 *
 * Source: Bundesnetzagentur, Nummernplan (https://www.bundesnetzagentur.de/DE/Fachthemen/Telekommunikation/Nummerierung/start.html);
 *         ITU-T E.164 national number length for +49 (max. 11 digits after 0).
 */
final class PhoneDetector extends RegexDetector
{
    public function type(): string
    {
        return 'DE_PHONE';
    }

    protected function pattern(): string
    {
        return '/(?<![\w+\-.\/(])(?:(?:\+49|0049)[ \-]?(?:\(0\)[ \-]?)?|0)[1-9]\d(?:[ \-\/]?\d){4,10}(?![\w\-]|[.,\/]\d)/u';
    }

    protected function normalize(string $value): string
    {
        $value = str_replace('(0)', '', $value);
        $digits = (string) preg_replace('/\D+/', '', $value);

        return match (true) {
            str_starts_with($digits, '0049') => substr($digits, 4),
            str_starts_with($value, '+49') => substr($digits, 2),
            default => substr($digits, 1),
        };
    }

    protected function defaultContextWords(): array
    {
        return ['telefon', 'tel', 'tel.', 'telefonnummer', 'rufnummer', 'handy', 'mobil', 'mobilnummer', 'fax', 'phone', 'mobile', 'call', 'kontakt', 'erreichbar'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^[1-9]\d{5,10}$/', $normalized) === 1;
    }

    protected function confidence(string $raw, bool $hasContext): float
    {
        if ($hasContext) {
            return 0.85;
        }

        $international = str_starts_with($raw, '+49') || str_starts_with($raw, '0049');
        $mobile = preg_match('/^(?:\+49|0049)?[ \-]?(?:\(0\)[ \-]?)?0?1[5-7]/', $raw) === 1;

        return $international || $mobile ? 0.7 : 0.5;
    }
}
