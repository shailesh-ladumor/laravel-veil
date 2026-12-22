<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\IN;

use Ladumor\Veil\Checksums\LuhnMod36;
use Ladumor\Veil\Detection\RegexDetector;

/**
 * GSTIN: state code + PAN + registration number (1-9, A-Z) + "Z" + Luhn mod 36 check character.
 *
 * Sources: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/in_/gstin.py
 *          State codes: GST portal state code list (stdnum's list plus 38 Ladakh,
 *          97 Other Territory and 99 Centre Jurisdiction).
 */
final class GstinDetector extends RegexDetector
{
    public const STATE_CODES = [
        '01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12', '13',
        '14', '15', '16', '17', '18', '19', '20', '21', '22', '23', '24', '25', '26',
        '27', '28', '29', '30', '31', '32', '33', '34', '35', '36', '37', '38', '97', '99',
    ];

    public function type(): string
    {
        return 'IN_GSTIN';
    }

    protected function pattern(): string
    {
        return '/(?<![A-Za-z0-9])\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z](?![A-Za-z0-9])/u';
    }

    protected function hasChecksum(): bool
    {
        return true;
    }

    protected function defaultContextWords(): array
    {
        return ['gst', 'gstin', 'gst no', 'gst number', 'gstn', 'जीएसटी'];
    }

    protected function validate(string $normalized): bool
    {
        return strlen($normalized) === 15
            && in_array(substr($normalized, 0, 2), self::STATE_CODES, true)
            && PanDetector::isPan(substr($normalized, 2, 10))
            && $normalized[13] === 'Z'
            && LuhnMod36::isValid($normalized);
    }
}
