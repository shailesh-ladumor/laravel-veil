<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\IN;

use Ladumor\Veil\Checksums\Verhoeff;
use Ladumor\Veil\Detection\RegexDetector;

/**
 * Aadhaar: 12 digits, first digit 2-9, not a palindrome, Verhoeff check digit.
 * The masked form "XXXX XXXX 1234" is never matched.
 *
 * Source: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/in_/aadhaar.py
 */
final class AadhaarDetector extends RegexDetector
{
    public function type(): string
    {
        return 'IN_AADHAAR';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/+])[2-9]\d{3}([ \-]?)\d{4}\1\d{4}(?![\w\-]|[.\/]\d)/u';
    }

    protected function hasChecksum(): bool
    {
        return true;
    }

    protected function defaultContextWords(): array
    {
        return ['aadhaar', 'aadhar', 'adhaar', 'uidai', 'uid', 'आधार', 'ஆதார்', 'ఆధార్', 'আধার', 'આધાર'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^[2-9]\d{11}$/', $normalized) === 1
            && $normalized !== strrev($normalized)
            && Verhoeff::isValid($normalized);
    }
}
