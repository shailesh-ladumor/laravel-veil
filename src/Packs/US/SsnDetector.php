<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\US;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * Social Security Number: AAA-GG-SSSS. Area not 000, 666 or 9xx (9xx also covers
 * the 987-65-4320..4329 advertising range and ITINs), group not 00, serial not 0000,
 * and not one of the publicly misused numbers. Without dashes a context word is required.
 *
 * Sources: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/us/ssn.py
 *          https://www.ssa.gov/employer/randomization.html
 */
final class SsnDetector extends RegexDetector
{
    /**
     * Numbers printed on sample cards and in advertising, never valid.
     */
    public const BLOCKLIST = ['078051120', '457555462', '219099999'];

    public function type(): string
    {
        return 'US_SSN';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])\d{3}([ \-]?)\d{2}\1\d{4}(?![\w\-]|[.\/]\d)/u';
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
        return ['ssn', 'social security', 'social security number', 'social security no', 'ss#', 'ss #', 'ssn#'];
    }

    protected function validate(string $normalized): bool
    {
        if (preg_match('/^(\d{3})(\d{2})(\d{4})$/', $normalized, $m) !== 1) {
            return false;
        }

        return $m[1] !== '000' && $m[1] !== '666' && $m[1][0] !== '9'
            && $m[2] !== '00' && $m[3] !== '0000'
            && ! in_array($normalized, self::BLOCKLIST, true);
    }
}
