<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\MX;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * RFC (Registro Federal de Contribuyentes): 13 characters for a person
 * (4 letters, birth date, 3-character homoclave) or 12 for a company
 * (3 letters, founding date, homoclave), e.g. GODE561231GR8. Some older RFCs
 * carry a wrong check digit, so a valid date is enough to count: 0.6, or 0.85
 * with a context word. A correct check digit raises it to 0.95 / 1.0.
 *
 * Source: SAT; algorithm as in https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/mx/rfc.py
 */
final class RfcDetector extends RegexDetector
{
    private const string ALPHABET = '0123456789ABCDEFGHIJKLMN&OPQRSTUVWXYZ ';

    public function type(): string
    {
        return 'MX_RFC';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/&])[A-Z&]{3,4}[ \-]?\d{6}[ \-]?[A-Z\d]{2}[A\d](?![\w\-]|[.\/]\d)/u';
    }

    protected function defaultContextWords(): array
    {
        return ['rfc', 'registro federal de contribuyentes', 'clave rfc', 'sat', 'homoclave', 'tax id'];
    }

    protected function validate(string $normalized): bool
    {
        if (preg_match('/^[A-Z&]{3,4}\d{2}(\d{2})(\d{2})[A-Z\d]{2}[A\d]$/', $normalized, $m) !== 1) {
            return false;
        }

        $month = (int) $m[1];
        $day = (int) $m[2];

        return $month >= 1 && $month <= 12 && $day >= 1 && $day <= 31;
    }

    protected function confidence(string $raw, bool $hasContext): float
    {
        $normalized = $this->normalize($raw);
        $checked = substr($normalized, -1) === self::checkDigit(substr($normalized, 0, -1));

        return match (true) {
            $checked && $hasContext => 1.0,
            $checked => 0.95,
            $hasContext => 0.85,
            default => 0.6,
        };
    }

    /**
     * The check digit for an RFC without its last character.
     */
    public static function checkDigit(string $rfc): string
    {
        $padded = str_pad($rfc, 12, ' ', STR_PAD_LEFT);
        $sum = 0;

        foreach (str_split($padded) as $i => $char) {
            $sum += (int) strpos(self::ALPHABET, $char) * (13 - $i);
        }

        $check = (11 - $sum % 11) % 11;

        return $check === 10 ? 'A' : (string) $check;
    }
}
