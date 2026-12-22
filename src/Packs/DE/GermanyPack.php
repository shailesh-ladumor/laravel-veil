<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\DE;

use Ladumor\Veil\Contracts\CountryPack;

final class GermanyPack implements CountryPack
{
    public function code(): string
    {
        return 'DE';
    }

    public function detectors(): array
    {
        return [
            new TaxIdDetector,
            new VatDetector,
            new PhoneDetector,
        ];
    }
}
