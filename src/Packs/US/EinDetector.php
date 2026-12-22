<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\US;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * Employer Identification Number: NN-NNNNNNN with an IRS-assigned prefix.
 * Context word always required (the shape is common).
 *
 * Sources: https://www.irs.gov/businesses/small-businesses-self-employed/how-eins-are-assigned-and-valid-ein-prefixes
 *          https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/us/ein.dat
 */
final class EinDetector extends RegexDetector
{
    public const PREFIXES = [
        '01', '02', '03', '04', '05', '06', '10', '11', '12', '13', '14', '15', '16', '20', '21', '22',
        '23', '24', '25', '26', '27', '30', '31', '32', '33', '34', '35', '36', '37', '38', '39', '40',
        '41', '42', '43', '44', '45', '46', '47', '48', '50', '51', '52', '53', '54', '55', '56', '57',
        '58', '59', '60', '61', '62', '63', '64', '65', '66', '67', '68', '71', '72', '73', '74', '75',
        '76', '77', '80', '81', '82', '83', '84', '85', '86', '87', '88', '90', '91', '92', '93', '94',
        '95', '98', '99',
    ];

    public function type(): string
    {
        return 'US_EIN';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])\d{2}-?\d{7}(?![\w\-]|[.\/]\d)/u';
    }

    protected function requiresContext(string $raw): bool
    {
        return true;
    }

    protected function defaultContextWords(): array
    {
        return ['ein', 'fein', 'employer identification', 'employer id', 'federal tax id', 'tax id', 'tin', 'irs number'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^\d{9}$/', $normalized) === 1 && in_array(substr($normalized, 0, 2), self::PREFIXES, true);
    }
}
