<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\IN;

use Ladumor\Veil\Contracts\CountryPack;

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
            new PassportDetector,
            new DrivingLicenceDetector,
        ];
    }
}
