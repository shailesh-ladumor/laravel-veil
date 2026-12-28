<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\CA;

use Ladumor\Veil\Contracts\CountryPack;

final class CanadaPack implements CountryPack
{
    public function code(): string
    {
        return 'CA';
    }

    public function detectors(): array
    {
        return [
            new SinDetector,
            new BusinessNumberDetector,
            new PhoneDetector,
        ];
    }
}
