<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\TR;

use Ladumor\Veil\Contracts\CountryPack;

final class TurkeyPack implements CountryPack
{
    public function code(): string
    {
        return 'TR';
    }

    public function detectors(): array
    {
        return [
            new TcKimlikDetector,
            new VknDetector,
            new PhoneDetector,
        ];
    }
}
