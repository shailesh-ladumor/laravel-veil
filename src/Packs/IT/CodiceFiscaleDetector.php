<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\IT;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * Codice fiscale of a person: 16 characters (surname, name, birth date,
 * place of birth) and a check letter, e.g. RSSMRA85T10A562S. Digits may be
 * replaced by the letters LMNPQRSTUV when two people would get the same code
 * ("omocodia").
 *
 * Source: Decreto ministeriale 23 dicembre 1976; algorithm as in
 *         https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/it/codicefiscale.py
 */
final class CodiceFiscaleDetector extends RegexDetector
{
    private const string ODD = '1 0 5 7 9 13 15 17 19 21 2 4 18 20 11 3 6 8 12 14 16 10 22 25 24 23';

    private const string OMOCODIA = 'LMNPQRSTUV';

    public function type(): string
    {
        return 'IT_CODICE_FISCALE';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])(?i:[A-Z]{6}[\dLMNP-V]{2}[ABCDEHLMPRST][\dLMNP-V]{2}[A-Z][\dLMNP-V]{3}[A-Z])(?![\w\-]|[.\/]\d)/u';
    }

    protected function hasChecksum(): bool
    {
        return true;
    }

    protected function defaultContextWords(): array
    {
        return ['codice fiscale', 'cod. fiscale', 'cod. fisc.', 'c.f.', 'cf', 'tessera sanitaria', 'fiscal code', 'tax code'];
    }

    protected function validate(string $normalized): bool
    {
        if (preg_match('/^[A-Z]{6}[\dLMNP-V]{2}[ABCDEHLMPRST][\dLMNP-V]{2}[A-Z][\dLMNP-V]{3}[A-Z]$/', $normalized) !== 1) {
            return false;
        }

        $day = (int) strtr(substr($normalized, 9, 2), self::OMOCODIA, '0123456789');

        if (! (($day >= 1 && $day <= 31) || ($day >= 41 && $day <= 71))) {
            return false;
        }

        return $normalized[15] === self::checkLetter(substr($normalized, 0, 15));
    }

    /**
     * The check letter for the first 15 characters.
     */
    public static function checkLetter(string $code): string
    {
        $odd = array_map('intval', explode(' ', self::ODD));
        $sum = 0;

        foreach (str_split($code) as $i => $char) {
            $value = ctype_digit($char) ? (int) $char : ord($char) - 65;

            $sum += $i % 2 === 0 ? $odd[$value] : $value;
        }

        return chr(65 + $sum % 26);
    }
}
