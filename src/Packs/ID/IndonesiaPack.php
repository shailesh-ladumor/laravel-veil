<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\ID;

use Ladumor\Veil\Contracts\CountryPack;

final class IndonesiaPack implements CountryPack
{
    public function code(): string
    {
        return 'ID';
    }

    public function detectors(): array
    {
        return [
            new NikDetector,
            new NpwpDetector,
            new PhoneDetector,
        ];
    }
}
