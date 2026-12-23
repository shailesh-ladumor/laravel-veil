<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\BR;

use Ladumor\Veil\Contracts\CountryPack;

final class BrazilPack implements CountryPack
{
    public function code(): string
    {
        return 'BR';
    }

    public function detectors(): array
    {
        return [
            new CpfDetector,
            new CnpjDetector,
            new PixDetector,
            new PhoneDetector,
        ];
    }
}
