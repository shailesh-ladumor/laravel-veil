<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\CA;

use Ladumor\Veil\Checksums\Luhn;
use Ladumor\Veil\Detection\RegexDetector;

/**
 * Business Number (BN) from the Canada Revenue Agency: 9 digits with a Luhn
 * check digit, often followed by a program account such as RT0001 (GST/HST)
 * or RP0001 (payroll), e.g. 123456782 RT0001. With the program account it
 * scores like any checksum; a bare 9-digit BN requires a context word.
 *
 * Source: https://www.canada.ca/en/services/taxes/business-number.html
 */
final class BusinessNumberDetector extends RegexDetector
{
    public function type(): string
    {
        return 'CA_BN';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])\d{9}(?:[ \-]?R[A-Z][ \-]?\d{4})?(?![\w\-]|[.\/]\d)/u';
    }

    protected function hasChecksum(): bool
    {
        return true;
    }

    protected function requiresContext(string $raw): bool
    {
        return ctype_digit($raw);
    }

    protected function defaultContextWords(): array
    {
        return ['bn', 'business number', 'business no', 'gst', 'hst', 'gst/hst', 'gst number', 'hst number', 'cra', 'numéro d\'entreprise', 'numero d\'entreprise', 'tps', 'tvh'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^\d{9}(?:R[A-Z]\d{4})?$/', $normalized) === 1
            && Luhn::isValid(substr($normalized, 0, 9))
            && substr($normalized, 0, 9) !== '000000000';
    }
}
