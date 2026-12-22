<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\IN;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * Indian driving licence number in the national (Sarathi) format:
 * state code (2 letters) + RTO code (2 digits) + year of issue (4 digits)
 * + serial (7 digits), e.g. MH14 20110012345 or MH-14-2011-0012345.
 *
 * There is no check digit; the state code and the year are validated.
 * Older state-specific formats are not detected.
 *
 * Source: https://en.wikipedia.org/wiki/Driving_licence_in_India
 */
final class DrivingLicenceDetector extends RegexDetector
{
    /**
     * State and union territory codes, old and new (OR/OD, UA/UK, TS/TG, DN/DD).
     */
    public const STATE_CODES = [
        'AN', 'AP', 'AR', 'AS', 'BR', 'CG', 'CH', 'DD', 'DL', 'DN', 'GA', 'GJ', 'HP', 'HR', 'JH', 'JK',
        'KA', 'KL', 'LA', 'LD', 'MH', 'ML', 'MN', 'MP', 'MZ', 'NL', 'OD', 'OR', 'PB', 'PY', 'RJ', 'SK',
        'TG', 'TN', 'TR', 'TS', 'UA', 'UK', 'UP', 'WB',
    ];

    public const FIRST_YEAR = 1950;

    public function type(): string
    {
        return 'IN_DRIVING_LICENCE';
    }

    protected function pattern(): string
    {
        return '/(?<![A-Za-z0-9\-])[A-Z]{2}[ \-]?\d{2}[ \-]?\d{4}[ \-]?\d{7}(?![A-Za-z0-9]|-\d)/u';
    }

    protected function defaultContextWords(): array
    {
        return [
            'driving licence', 'driving license', 'licence', 'license', 'licence no', 'license no',
            'dl', 'dl no', 'dl number', 'ड्राइविंग लाइसेंस', 'लाइसेंस',
        ];
    }

    protected function baseConfidence(): float
    {
        return 0.7;
    }

    protected function validate(string $normalized): bool
    {
        if (preg_match('/^([A-Z]{2})(\d{2})(\d{4})(\d{7})$/', $normalized, $parts) !== 1) {
            return false;
        }

        $year = (int) $parts[3];

        return in_array($parts[1], self::STATE_CODES, true)
            && $parts[2] !== '00'
            && $year >= self::FIRST_YEAR
            && $year <= (int) date('Y')
            && $parts[4] !== '0000000';
    }
}
