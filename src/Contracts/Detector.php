<?php

declare(strict_types=1);

namespace Ladumor\Veil\Contracts;

use Ladumor\Veil\Detection\Finding;

interface Detector
{
    /**
     * The type name, e.g. "EMAIL" or "IN_PAN".
     */
    public function type(): string;

    /**
     * Find every candidate value in the given text.
     *
     * @return iterable<Finding>
     */
    public function detect(string $text): iterable;
}
