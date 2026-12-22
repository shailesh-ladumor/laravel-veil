<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\IN;

use Ladumor\Veil\Checksums\Luhn;
use Ladumor\Veil\Detection\RegexDetector;

/**
 * Voter ID (EPIC): 3 letters + 7 digits, the digits carry a Luhn check digit.
 * A context word is required, as the shape is common in reference numbers.
 *
 * Source: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/in_/epic.py
 */
final class VoterIdDetector extends RegexDetector
{
    public function type(): string
    {
        return 'IN_VOTER_ID';
    }

    protected function pattern(): string
    {
        return '/(?<![A-Za-z0-9])[A-Z]{3}\d{7}(?![A-Za-z0-9])/u';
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
        return ['voter', 'voter id', 'voter card', 'epic', 'epic no', 'election card', 'electoral', 'मतदाता', 'वोटर', 'मतदाता पहचान पत्र'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^[A-Z]{3}\d{7}$/', $normalized) === 1 && Luhn::isValid(substr($normalized, 3));
    }
}
