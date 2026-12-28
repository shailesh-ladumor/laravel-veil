<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\FR;

use Ladumor\Veil\Contracts\CountryPack;

final class FrancePack implements CountryPack
{
    public function code(): string
    {
        return 'FR';
    }

    public function detectors(): array
    {
        return [
            new NirDetector,
            new SiretDetector,
            new SirenDetector,
            new PhoneDetector,
        ];
    }
}
