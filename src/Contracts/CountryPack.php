<?php

declare(strict_types=1);

namespace Ladumor\Veil\Contracts;

interface CountryPack
{
    /**
     * ISO 3166-1 alpha-2 country code, e.g. "IN".
     */
    public function code(): string;

    /**
     * @return array<int, Detector>
     */
    public function detectors(): array;
}
