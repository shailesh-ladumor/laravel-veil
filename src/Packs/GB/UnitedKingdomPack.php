<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\GB;

use Ladumor\Veil\Contracts\CountryPack;

final class UnitedKingdomPack implements CountryPack
{
    public function code(): string
    {
        return 'GB';
    }

    public function detectors(): array
    {
        return [
            new NinoDetector,
            new UtrDetector,
            new SortCodeDetector,
            new PhoneDetector,
        ];
    }
}
