<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\US;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * North American Numbering Plan numbers: optional +1 / 1, area code and exchange
 * starting 2-9 and not N11. A bare 10-digit number scores 0.5 (below the default
 * threshold) unless a context word is near.
 *
 * Source: NANPA, numbering resources (https://nationalnanpa.com/area_codes/index.html).
 */
final class PhoneDetector extends RegexDetector
{
    public function type(): string
    {
        return 'US_PHONE';
    }

    protected function pattern(): string
    {
        return '/(?<![\w+\-.\/(])(?:(?:\+1|1)[ \-.]?)?(?:\([2-9]\d{2}\)[ \-.]?|[2-9]\d{2}[ \-.]?)[2-9]\d{2}[ \-.]?\d{4}(?![\w\-]|[.\/]\d)/u';
    }

    protected function normalize(string $value): string
    {
        $digits = (string) preg_replace('/\D+/', '', $value);

        return strlen($digits) === 11 && $digits[0] === '1' ? substr($digits, 1) : $digits;
    }

    protected function defaultContextWords(): array
    {
        return ['phone', 'tel', 'telephone', 'cell', 'mobile', 'call', 'text', 'sms', 'fax', 'contact', 'ph'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^[2-9]\d{2}[2-9]\d{6}$/', $normalized) === 1
            && substr($normalized, 1, 2) !== '11'
            && substr($normalized, 4, 2) !== '11';
    }

    protected function confidence(string $raw, bool $hasContext): float
    {
        if ($hasContext) {
            return 0.85;
        }

        return ctype_digit($raw) && strlen($raw) === 10 ? 0.5 : 0.7;
    }
}
