<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\AU;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * Australian Business Number (also held by sole traders): 11 digits, usually
 * written 51 824 753 556. Subtract 1 from the first digit; the sum weighted
 * 10, 1, 3, 5, …, 19 must be a multiple of 89. Written without spaces it needs
 * a context word.
 *
 * Source: https://abr.business.gov.au/Help/AbnFormat
 */
final class AbnDetector extends RegexDetector
{
    private const WEIGHTS = [10, 1, 3, 5, 7, 9, 11, 13, 15, 17, 19];

    public function type(): string
    {
        return 'AU_ABN';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])(?:[1-9]\d \d{3} \d{3} \d{3}|[1-9]\d{10})(?![\w\-]|[.\/]\d)/u';
    }

    protected function hasChecksum(): bool
    {
        return true;
    }

    protected function requiresContext(string $raw): bool
    {
        return ! str_contains($raw, ' ');
    }

    protected function defaultContextWords(): array
    {
        return ['abn', 'australian business number', 'business number'];
    }

    protected function validate(string $normalized): bool
    {
        if (preg_match('/^[1-9]\d{10}$/', $normalized) !== 1) {
            return false;
        }

        $sum = 0;

        foreach (str_split($normalized) as $i => $digit) {
            $sum += ((int) $digit - ($i === 0 ? 1 : 0)) * self::WEIGHTS[$i];
        }

        return $sum % 89 === 0;
    }
}
