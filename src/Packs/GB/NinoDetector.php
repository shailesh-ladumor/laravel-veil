<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\GB;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * National Insurance number: two prefix letters, six digits and a suffix
 * letter A-D, e.g. AB 12 34 56 C. There is no check digit; the allocation
 * rules for the prefix are checked.
 *
 * Source: HMRC National Insurance Manual, NIM39110
 *         https://www.gov.uk/hmrc-internal-manuals/national-insurance-manual/nim39110
 */
final class NinoDetector extends RegexDetector
{
    /**
     * Prefixes that are never allocated.
     */
    public const UNUSED_PREFIXES = ['BG', 'GB', 'KN', 'NK', 'NT', 'TN', 'ZZ'];

    public function type(): string
    {
        return 'GB_NINO';
    }

    protected function pattern(): string
    {
        return '/(?<![A-Za-z0-9])[A-Z]{2} ?\d{2} ?\d{2} ?\d{2} ?[A-D](?![A-Za-z0-9])/u';
    }

    protected function defaultContextWords(): array
    {
        return ['national insurance', 'national insurance number', 'ni number', 'ni no', 'nino', 'nin'];
    }

    protected function baseConfidence(): float
    {
        return 0.7;
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^[A-CEGHJ-PR-TW-Z][A-CEGHJ-NPR-TW-Z]\d{6}[A-D]$/', $normalized) === 1
            && ! in_array(substr($normalized, 0, 2), self::UNUSED_PREFIXES, true);
    }
}
