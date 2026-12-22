<?php

declare(strict_types=1);

namespace Ladumor\Veil\Contracts;

/**
 * A detector that can strictly validate a single, isolated value.
 * Every such detector is also available as a validation rule.
 */
interface ValidatesValue
{
    public function isValid(string $value): bool;
}
