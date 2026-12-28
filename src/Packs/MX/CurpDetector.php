<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\MX;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * CURP (Clave Única de Registro de Población): 18 characters with the name,
 * birth date, sex, state of birth and a check digit, e.g. GOMC850101HDFRRL06.
 *
 * Source: RENAPO, Instructivo normativo para la asignación de la CURP;
 *         algorithm as in https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/mx/curp.py
 */
final class CurpDetector extends RegexDetector
{
    private const string ALPHABET = '0123456789ABCDEFGHIJKLMN_OPQRSTUVWXYZ';

    private const string STATES = 'AS|BC|BS|CC|CL|CM|CS|CH|DF|DG|GT|GR|HG|JC|MC|MN|MS|NT|NL|OC|PL|QT|QR|SP|SL|SR|TC|TS|TL|VZ|YN|ZS|NE';

    public function type(): string
    {
        return 'MX_CURP';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])[A-Z][AEIOUX][A-Z]{2}\d{6}[HMX](?:'.self::STATES.')[B-DF-HJ-NP-TV-Z]{3}[A-Z\d]\d(?![\w\-]|[.\/]\d)/u';
    }

    protected function hasChecksum(): bool
    {
        return true;
    }

    protected function defaultContextWords(): array
    {
        return ['curp', 'clave única de registro de población', 'clave unica de registro de poblacion', 'clave única', 'clave unica'];
    }

    protected function validate(string $normalized): bool
    {
        if (preg_match('/^[A-Z]{4}\d{2}(\d{2})(\d{2})[HMX][A-Z]{5}[A-Z\d]\d$/', $normalized, $m) !== 1) {
            return false;
        }

        $month = (int) $m[1];
        $day = (int) $m[2];

        return $month >= 1 && $month <= 12 && $day >= 1 && $day <= 31
            && $normalized[17] === self::checkDigit(substr($normalized, 0, 17));
    }

    /**
     * The check digit for the first 17 characters.
     */
    public static function checkDigit(string $code): string
    {
        $sum = 0;

        foreach (str_split($code) as $i => $char) {
            $sum += (int) strpos(self::ALPHABET, $char) * (18 - $i);
        }

        return (string) ((10 - $sum % 10) % 10);
    }
}
