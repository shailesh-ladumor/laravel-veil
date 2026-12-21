<?php

declare(strict_types=1);

namespace Veil\Packs\IN;

use Veil\Contracts\CountryPack;

final class IndiaPack implements CountryPack
{
    public function code(): string
    {
        return 'IN';
    }

    public function detectors(): array
    {
        return [
            new AadhaarDetector,
            new PanDetector,
            new GstinDetector,
            new UpiDetector,
            new IfscDetector,
            new MobileDetector,
            new VoterIdDetector,
        ];
    }
}
