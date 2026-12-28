<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\IT;

use Ladumor\Veil\Contracts\CountryPack;

final class ItalyPack implements CountryPack
{
    public function code(): string
    {
        return 'IT';
    }

    public function detectors(): array
    {
        return [
            new CodiceFiscaleDetector,
            new PartitaIvaDetector,
            new PhoneDetector,
        ];
    }
}
