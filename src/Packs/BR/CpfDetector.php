<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\BR;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * CPF (Cadastro de Pessoas Físicas): 11 digits, written 000.000.000-00,
 * with two mod 11 check digits. Numbers of one repeated digit are rejected.
 *
 * Source: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/br/cpf.py
 */
final class CpfDetector extends RegexDetector
{
    public function type(): string
    {
        return 'BR_CPF';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])\d{3}(\.?)\d{3}\1\d{3}-?\d{2}(?![\w\-]|[.\/]\d)/u';
    }

    protected function hasChecksum(): bool
    {
        return true;
    }

    protected function defaultContextWords(): array
    {
        return ['cpf', 'cadastro de pessoas físicas', 'cadastro de pessoa física', 'cadastro de pessoas fisicas'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^\d{11}$/', $normalized) === 1
            && preg_match('/^(\d)\1{10}$/', $normalized) !== 1
            && substr($normalized, 9) === self::checkDigits(substr($normalized, 0, 9));
    }

    /**
     * The two check digits for the first nine digits.
     */
    public static function checkDigits(string $nineDigits): string
    {
        $first = 0;
        $second = 0;

        foreach (str_split($nineDigits) as $i => $digit) {
            $first += (10 - $i) * (int) $digit;
            $second += (11 - $i) * (int) $digit;
        }

        $first = (11 - $first % 11) % 11 % 10;
        $second = (11 - ($second + 2 * $first) % 11) % 11 % 10;

        return $first.$second;
    }
}
