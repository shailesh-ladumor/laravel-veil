<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\AU;

use Ladumor\Veil\Contracts\CountryPack;

final class AustraliaPack implements CountryPack
{
    public function code(): string
    {
        return 'AU';
    }

    public function detectors(): array
    {
        return [
            new TfnDetector,
            new AbnDetector,
            new MedicareDetector,
            new PhoneDetector,
        ];
    }
}
