<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\CA;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * Canadian phone numbers: North American Numbering Plan numbers whose area
 * code is assigned to Canada, e.g. (416) 555-0123 or +1 604 555 0123. A bare
 * 10-digit number scores 0.5 unless a context word is near. With the US pack
 * also enabled, a Canadian number gets the type of whichever pack comes first
 * in "countries".
 *
 * Source: CNAC, Canadian area codes (https://www.cnac.ca/area_code_maps/canadian_area_codes.htm)
 */
final class PhoneDetector extends RegexDetector
{
    /** Canadian geographic area codes. */
    private const array AREA_CODES = [
        '204', '226', '236', '249', '250', '257', '263', '289', '306', '343', '354', '365', '367', '368', '382',
        '403', '416', '418', '428', '431', '437', '438', '450', '460', '468', '474', '506', '514', '519', '548',
        '579', '581', '584', '587', '604', '613', '639', '647', '672', '683', '705', '709', '742', '753', '778',
        '780', '782', '807', '819', '825', '867', '873', '879', '902', '905', '942',
    ];

    public function type(): string
    {
        return 'CA_PHONE';
    }

    protected function pattern(): string
    {
        return '/(?<![\w+\-.\/(])(?:(?:\+1|1)[ \-.]?)?(?:\([2-9]\d{2}\)[ \-.]?|[2-9]\d{2}[ \-.]?)[2-9]\d{2}[ \-.]?\d{4}(?![\w\-]|[.\/]\d)/u';
    }

    protected function normalize(string $value): string
    {
        $digits = (string) preg_replace('/\D+/', '', $value);

        return strlen($digits) === 11 && $digits[0] === '1' ? substr($digits, 1) : $digits;
    }

    protected function defaultContextWords(): array
    {
        return ['phone', 'tel', 'telephone', 'téléphone', 'cell', 'cellulaire', 'mobile', 'call', 'text', 'sms', 'fax', 'contact', 'ph'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^[2-9]\d{2}[2-9]\d{6}$/', $normalized) === 1
            && in_array(substr($normalized, 0, 3), self::AREA_CODES, true)
            && substr($normalized, 4, 2) !== '11';
    }

    protected function confidence(string $raw, bool $hasContext): float
    {
        if ($hasContext) {
            return 0.85;
        }

        return ctype_digit($raw) && strlen($raw) === 10 ? 0.5 : 0.7;
    }
}
