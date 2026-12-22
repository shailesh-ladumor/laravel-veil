<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\IN;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * Indian passport number: one letter + 7 digits, e.g. A1234567. There is no
 * check digit and the shape is common in invoice and product codes, so a
 * context word such as "passport" is always required.
 *
 * Source: https://en.wikipedia.org/wiki/Indian_passport
 */
final class PassportDetector extends RegexDetector
{
    public function type(): string
    {
        return 'IN_PASSPORT';
    }

    protected function pattern(): string
    {
        return '/(?<![A-Za-z0-9])[A-Z] ?\d{7}(?![A-Za-z0-9])/u';
    }

    protected function requiresContext(string $raw): bool
    {
        return true;
    }

    protected function defaultContextWords(): array
    {
        return ['passport', 'passport no', 'passport number', 'पासपोर्ट', 'पासपोर्ट नंबर'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^[A-Z]\d{7}$/', $normalized) === 1 && substr($normalized, 1) !== '0000000';
    }
}
