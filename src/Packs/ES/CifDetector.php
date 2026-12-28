<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\ES;

use Ladumor\Veil\Checksums\Luhn;
use Ladumor\Veil\Detection\RegexDetector;

/**
 * CIF (Código de Identificación Fiscal, the NIF of a company): an
 * organisation letter, 7 digits and a check digit or letter, e.g. B12345674.
 * The check is the Luhn check digit of the 7 digits, written as a letter
 * ("JABCDEFGHI") for some organisation types. A context word is required.
 *
 * Source: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/es/cif.py
 */
final class CifDetector extends RegexDetector
{
    public function type(): string
    {
        return 'ES_CIF';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])[ABCDEFGHJNPQRSUVW][ \-]?\d{2}\.?\d{3}\.?\d{2}[ \-]?[\dA-J](?![\w\-]|[.\/]\d)/u';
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
        return ['cif', 'nif', 'código de identificación fiscal', 'codigo de identificacion fiscal', 'empresa', 'sociedad', 'razón social', 'razon social', 'company', 'tax id', 'vat'];
    }

    protected function validate(string $normalized): bool
    {
        if (preg_match('/^[ABCDEFGHJNPQRSUVW]\d{7}[\dA-J]$/', $normalized) !== 1) {
            return false;
        }

        $digit = Luhn::checkCharacter(substr($normalized, 1, 7));
        $letter = 'JABCDEFGHI'[(int) $digit];
        $check = $normalized[8];

        return match (true) {
            str_contains('PQRSNW', $normalized[0]) => $check === $letter,
            str_contains('ABEH', $normalized[0]) => $check === $digit,
            default => $check === $digit || $check === $letter,
        };
    }
}
