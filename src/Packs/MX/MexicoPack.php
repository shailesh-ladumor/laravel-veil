<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\MX;

use Ladumor\Veil\Contracts\CountryPack;

final class MexicoPack implements CountryPack
{
    public function code(): string
    {
        return 'MX';
    }

    public function detectors(): array
    {
        return [
            new CurpDetector,
            new RfcDetector,
            new PhoneDetector,
        ];
    }
}
