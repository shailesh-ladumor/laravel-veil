<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\CA;

use Ladumor\Veil\Checksums\Luhn;
use Ladumor\Veil\Detection\RegexDetector;

/**
 * SIN (Social Insurance Number): 9 digits with a Luhn check digit, e.g.
 * 046 454 286. SINs do not start with 0 or 8. A Luhn check is weak for a bare
 * 9-digit number, so a context word is required.
 *
 * Source: https://www.canada.ca/en/employment-social-development/services/sin.html
 */
final class SinDetector extends RegexDetector
{
    public function type(): string
    {
        return 'CA_SIN';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])\d{3}([ \-]?)\d{3}\1\d{3}(?![\w\-]|[.\/]\d)/u';
    }

    protected function hasChecksum(): bool
    {
        return true;
    }

    protected function requiresContext(string $raw): bool
    {
        return true;
    }

    protected function defaultContextWords(): array
    {
        return ['sin', 'social insurance number', 'social insurance no', 'nas', "numéro d'assurance sociale", "numero d'assurance sociale", 'assurance sociale'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^[1-79]\d{8}$/', $normalized) === 1 && Luhn::isValid($normalized);
    }
}
