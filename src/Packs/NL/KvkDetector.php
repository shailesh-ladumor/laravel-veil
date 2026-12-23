<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\NL;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * KvK number (Kamer van Koophandel, the Dutch business register, which includes
 * sole traders): 8 digits with no check digit, e.g. 12345678. A context word
 * such as "KvK" is required.
 *
 * Source: https://www.kvk.nl/over-kvk/over-het-handelsregister/
 */
final class KvkDetector extends RegexDetector
{
    public function type(): string
    {
        return 'NL_KVK';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])\d{8}(?![\w\-]|[.\/]\d)/u';
    }

    protected function requiresContext(string $raw): bool
    {
        return true;
    }

    protected function defaultContextWords(): array
    {
        return ['kvk', 'kvk-nummer', 'kvk nummer', 'kvknummer', 'kamer van koophandel', 'handelsregister', 'chamber of commerce'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^\d{8}$/', $normalized) === 1 && $normalized !== '00000000';
    }
}
