<?php

declare(strict_types=1);

namespace Ladumor\Veil\Exceptions;

use InvalidArgumentException;

final class VeilException extends InvalidArgumentException
{
    public static function unknownPack(string $code): self
    {
        return new self("No country pack is registered for [{$code}]. Add it to veil.packs or call Veil::extend().");
    }

    public static function invalidPack(string $code, string $class): self
    {
        return new self("The pack [{$class}] registered for [{$code}] must implement Ladumor\\Veil\\Contracts\\CountryPack.");
    }

    public static function unknownGlobalDetector(string $name): self
    {
        return new self("Unknown global detector [{$name}].");
    }

    public static function unknownMode(string $mode): self
    {
        return new self("Unknown Veil mode [{$mode}]. Use tokenize, redact or mask.");
    }

    public static function unknownVaultDriver(string $driver): self
    {
        return new self("Unknown Veil vault driver [{$driver}]. Use array or cache.");
    }

    public static function invalidTokenFormat(string $format): self
    {
        return new self("The token format [{$format}] must contain exactly one %s (type) followed by one %d (counter).");
    }
}
