<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\ES;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * DNI (Documento Nacional de Identidad, also the NIF of Spanish citizens):
 * 8 digits and a check letter, e.g. 12345678Z. The letter is the number
 * mod 23 in "TRWAGMYFPDXBNJZSQVHLCKE".
 *
 * Source: https://www.interior.gob.es/opencms/es/servicios-al-ciudadano/tramites-y-gestiones/dni/calculo-del-digito-de-control-del-nif-nie/
 */
final class DniDetector extends RegexDetector
{
    public const LETTERS = 'TRWAGMYFPDXBNJZSQVHLCKE';

    public function type(): string
    {
        return 'ES_DNI';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])\d{2}\.?\d{3}\.?\d{3}[ \-]?[A-Za-z](?![\w\-]|[.\/]\d)/u';
    }

    protected function hasChecksum(): bool
    {
        return true;
    }

    protected function defaultContextWords(): array
    {
        return ['dni', 'nif', 'documento nacional de identidad', 'documento de identidad', 'número de identificación fiscal', 'numero de identificacion fiscal', 'national id'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^\d{8}[A-Z]$/', $normalized) === 1
            && $normalized[8] === self::letter(substr($normalized, 0, 8));
    }

    public static function letter(string $digits): string
    {
        return self::LETTERS[(int) $digits % 23];
    }
}
