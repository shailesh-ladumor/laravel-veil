<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\BR;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * CNPJ (company registry number): 14 characters, written 00.000.000/0000-00,
 * with two mod 11 check digits. Since July 2026 the first 12 characters may
 * also be letters; each character counts as its ASCII code minus 48.
 *
 * An alphanumeric CNPJ written without its dots or slash needs a context word,
 * as 14-character codes are common.
 *
 * Sources: https://github.com/arthurdejong/python-stdnum/blob/master/stdnum/br/cnpj.py
 *          Receita Federal, CNPJ alfanumérico (Instrução Normativa RFB nº 2.229/2024)
 */
final class CnpjDetector extends RegexDetector
{
    private const FIRST_WEIGHTS = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

    private const SECOND_WEIGHTS = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

    public function type(): string
    {
        return 'BR_CNPJ';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])[0-9A-Z]{2}\.?[0-9A-Z]{3}\.?[0-9A-Z]{3}\/?[0-9A-Z]{4}-?\d{2}(?![\w\-]|[.\/]\d)/u';
    }

    protected function hasChecksum(): bool
    {
        return true;
    }

    protected function requiresContext(string $raw): bool
    {
        return preg_match('/[A-Z]/', $raw) === 1 && strpbrk($raw, './') === false;
    }

    protected function defaultContextWords(): array
    {
        return ['cnpj', 'cadastro nacional da pessoa jurídica', 'cadastro nacional da pessoa juridica'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^[0-9A-Z]{12}\d{2}$/', $normalized) === 1
            && preg_match('/^(.)\1{13}$/', $normalized) !== 1
            && substr($normalized, 12) === self::checkDigits(substr($normalized, 0, 12));
    }

    /**
     * The two check digits for the first twelve characters.
     */
    public static function checkDigits(string $base): string
    {
        $first = self::digit($base, self::FIRST_WEIGHTS);

        return $first.self::digit($base.$first, self::SECOND_WEIGHTS);
    }

    /**
     * @param  list<int>  $weights
     */
    private static function digit(string $chars, array $weights): string
    {
        $sum = 0;

        foreach ($weights as $i => $weight) {
            $sum += (ord($chars[$i]) - 48) * $weight;
        }

        $remainder = $sum % 11;

        return (string) ($remainder < 2 ? 0 : 11 - $remainder);
    }
}
