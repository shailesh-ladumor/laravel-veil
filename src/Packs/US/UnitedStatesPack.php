<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\US;

use Ladumor\Veil\Contracts\CountryPack;

final class UnitedStatesPack implements CountryPack
{
    public function code(): string
    {
        return 'US';
    }

    public function detectors(): array
    {
        return [
            new SsnDetector,
            new ItinDetector,
            new EinDetector,
            new PhoneDetector,
        ];
    }
}
