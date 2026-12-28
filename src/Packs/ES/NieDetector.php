<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\ES;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * NIE (Número de Identidad de Extranjero): X, Y or Z, 7 digits and a check
 * letter, e.g. X1234567L. X, Y and Z count as 0, 1 and 2, then the DNI letter
 * rule applies.
 *
 * Source: https://www.interior.gob.es/opencms/es/servicios-al-ciudadano/tramites-y-gestiones/dni/calculo-del-digito-de-control-del-nif-nie/
 */
final class NieDetector extends RegexDetector
{
    public function type(): string
    {
        return 'ES_NIE';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])[XYZxyz][ \-]?\d{7}[ \-]?[A-Za-z](?![\w\-]|[.\/]\d)/u';
    }

    protected function hasChecksum(): bool
    {
        return true;
    }

    protected function defaultContextWords(): array
    {
        return ['nie', 'nif', 'número de identidad de extranjero', 'numero de identidad de extranjero', 'tarjeta de residencia', 'residence card', 'foreigner id'];
    }

    protected function validate(string $normalized): bool
    {
        if (preg_match('/^[XYZ]\d{7}[A-Z]$/', $normalized) !== 1) {
            return false;
        }

        $digits = strtr($normalized[0], 'XYZ', '012').substr($normalized, 1, 7);

        return $normalized[8] === DniDetector::letter($digits);
    }
}
