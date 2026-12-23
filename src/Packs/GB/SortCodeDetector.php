<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\GB;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * Bank sort code: six digits, usually written 12-34-56. The shape matches dates
 * and many references, so a context word such as "sort code" is required.
 *
 * Source: https://www.wearepay.uk/what-we-do/payment-systems/bacs-payment-system/
 */
final class SortCodeDetector extends RegexDetector
{
    public function type(): string
    {
        return 'GB_SORT_CODE';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])\d{2}([ \-]?)\d{2}\1\d{2}(?![\w\-]|[.\/]\d)/u';
    }

    protected function requiresContext(string $raw): bool
    {
        return true;
    }

    protected function defaultContextWords(): array
    {
        return ['sort code', 'sort-code', 'sortcode', 'sort no'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^\d{6}$/', $normalized) === 1 && $normalized !== '000000';
    }
}
