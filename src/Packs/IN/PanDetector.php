<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\IN;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * Permanent Account Number: AAAAA9999A, 4th letter is the holder type, digits not 0000.
 *
 * Source: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/in_/pan.py
 */
final class PanDetector extends RegexDetector
{
    /**
     * Holder types (4th character): AOP, BOI, Company, Firm, Government, HUF,
     * Artificial juridical person, Krish (trust), Local authority, Person, Trust.
     */
    public const HOLDER_TYPES = 'ABCFGHJKLPT';

    public function type(): string
    {
        return 'IN_PAN';
    }

    protected function pattern(): string
    {
        return '/(?<![A-Za-z0-9])[A-Z]{3}['.self::HOLDER_TYPES.'][A-Z]\d{4}[A-Z](?![A-Za-z0-9])/u';
    }

    protected function defaultContextWords(): array
    {
        return ['pan', 'pan card', 'pan no', 'permanent account number', 'income tax', 'पैन', 'पैन कार्ड', 'स्थायी खाता संख्या'];
    }

    protected function baseConfidence(): float
    {
        return 0.7;
    }

    protected function validate(string $normalized): bool
    {
        return self::isPan($normalized);
    }

    public static function isPan(string $value): bool
    {
        return preg_match('/^[A-Z]{3}['.self::HOLDER_TYPES.'][A-Z]\d{4}[A-Z]$/', $value) === 1
            && substr($value, 5, 4) !== '0000';
    }
}
