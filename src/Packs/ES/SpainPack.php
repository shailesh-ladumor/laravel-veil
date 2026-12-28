<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\ES;

use Ladumor\Veil\Contracts\CountryPack;

final class SpainPack implements CountryPack
{
    public function code(): string
    {
        return 'ES';
    }

    public function detectors(): array
    {
        return [
            new DniDetector,
            new NieDetector,
            new CifDetector,
            new PhoneDetector,
        ];
    }
}
