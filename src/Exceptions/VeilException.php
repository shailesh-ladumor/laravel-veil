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

    public static function invalidPatternType(string $type): self
    {
        return new self("The custom pattern type [{$type}] must start with a letter and use only letters, digits and underscores, e.g. CUSTOMER_ID.");
    }

    public static function invalidPattern(string $type, string $pattern): self
    {
        return new self("The custom pattern for [{$type}] is not a valid regular expression: [{$pattern}]. Include the delimiters, e.g. '/\\bCUST-\\d{6}\\b/'.");
    }

    public static function invalidPatternConfidence(string $type): self
    {
        return new self("The confidence of the custom pattern [{$type}] must be between 0 and 1.");
    }

    public static function invalidAllowPattern(string $pattern): self
    {
        return new self("The allow pattern [{$pattern}] in veil.allow_patterns is not a valid regular expression.");
    }
}
