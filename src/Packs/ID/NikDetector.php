<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\ID;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * NIK (Nomor Induk Kependudukan, the e-KTP number): 16 digits made of a
 * province, regency and district code, the birth date as DDMMYY (40 added to
 * the day for women) and a 4-digit serial. There is no check digit; the
 * province code and the date are validated. A context word such as "NIK" or
 * "KTP" is required, as many other numbers have 16 digits.
 *
 * Sources: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/id/nik.py
 *          https://id.wikipedia.org/wiki/Nomor_Induk_Kependudukan
 */
final class NikDetector extends RegexDetector
{
    /**
     * First two digits: province codes (Kemendagri), Papua's newer provinces included.
     */
    public const PROVINCE_CODES = [
        '11', '12', '13', '14', '15', '16', '17', '18', '19', '21',
        '31', '32', '33', '34', '35', '36', '51', '52', '53',
        '61', '62', '63', '64', '65', '71', '72', '73', '74', '75', '76',
        '81', '82', '91', '92', '93', '94', '95', '96', '97',
    ];

    public function type(): string
    {
        return 'ID_NIK';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])\d{16}(?![\w\-]|[.\/]\d)/u';
    }

    protected function requiresContext(string $raw): bool
    {
        return true;
    }

    protected function defaultContextWords(): array
    {
        return ['nik', 'nomor induk kependudukan', 'ktp', 'e-ktp', 'no ktp', 'nomor ktp', 'kartu tanda penduduk'];
    }

    protected function validate(string $normalized): bool
    {
        if (preg_match('/^(\d{2})(\d{2})(\d{2})(\d{2})(\d{2})\d{2}(\d{4})$/', $normalized, $parts) !== 1) {
            return false;
        }

        [, $province, $regency, $district, $day, $month, $serial] = $parts;
        $day = (int) $day > 40 ? (int) $day - 40 : (int) $day;

        return in_array($province, self::PROVINCE_CODES, true)
            && $regency !== '00'
            && $district !== '00'
            && $serial !== '0000'
            // Any leap year, so 29 February is accepted: the century is not encoded.
            && checkdate((int) $month, $day, 2000);
    }
}
