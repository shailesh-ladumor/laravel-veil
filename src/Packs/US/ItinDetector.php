<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\US;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * Individual Taxpayer Identification Number: 9XX-GG-XXXX with the group (4th-5th
 * digits) in 50-65, 70-88, 90-92 or 94-99. The SSA advertising block 987-65-4320..4329
 * is excluded. Without dashes a context word is required.
 *
 * Sources: IRS, "Individual Taxpayer Identification Number"
 *          (https://www.irs.gov/individuals/individual-taxpayer-identification-number);
 *          https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/us/itin.py
 *          (stdnum predates the 50-65 range added by the IRS);
 *          https://www.ssa.gov/history/ssn/misused.html (advertising numbers).
 */
final class ItinDetector extends RegexDetector
{
    public function type(): string
    {
        return 'US_ITIN';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])9\d{2}([ \-]?)\d{2}\1\d{4}(?![\w\-]|[.\/]\d)/u';
    }

    protected function requiresContext(string $raw): bool
    {
        return ! str_contains($raw, '-');
    }

    protected function baseConfidence(): float
    {
        return 0.7;
    }

    protected function defaultContextWords(): array
    {
        return ['itin', 'taxpayer identification', 'individual taxpayer', 'tin', 'tax id'];
    }

    protected function validate(string $normalized): bool
    {
        if (preg_match('/^9\d{2}(\d{2})\d{4}$/', $normalized, $m) !== 1) {
            return false;
        }

        if (str_starts_with($normalized, '98765432')) {
            return false;
        }

        $group = (int) $m[1];

        return ($group >= 50 && $group <= 65)
            || ($group >= 70 && $group <= 88)
            || ($group >= 90 && $group <= 92)
            || ($group >= 94 && $group <= 99);
    }
}
