<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\IN;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * IFSC: 4-letter bank code, "0", 6-character branch code. Format only.
 *
 * Source: Reserve Bank of India, IFSC structure (https://www.rbi.org.in/Scripts/FAQView.aspx?Id=60).
 */
final class IfscDetector extends RegexDetector
{
    public function type(): string
    {
        return 'IN_IFSC';
    }

    protected function pattern(): string
    {
        return '/(?<![A-Za-z0-9])[A-Z]{4}0[A-Z0-9]{6}(?![A-Za-z0-9])/u';
    }

    protected function defaultContextWords(): array
    {
        return ['ifsc', 'ifsc code', 'ifs code', 'branch code', 'आईएफएससी'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $normalized) === 1;
    }
}
