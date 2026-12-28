<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\NL;

use Ladumor\Veil\Contracts\CountryPack;

final class NetherlandsPack implements CountryPack
{
    public function code(): string
    {
        return 'NL';
    }

    public function detectors(): array
    {
        return [
            new BsnDetector,
            new KvkDetector,
            new PhoneDetector,
        ];
    }
}
