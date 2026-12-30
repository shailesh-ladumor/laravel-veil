<?php

declare(strict_types=1);

namespace Ladumor\Veil\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Ladumor\Veil\Detection\MaskResult mask(string $text, ?string $vault = null, ?string $mode = null)
 * @method static string unmask(string $text, string $vault)
 * @method static \Ladumor\Veil\Streaming\StreamUnmasker streamUnmasker(string $vault)
 * @method static \Generator<int, string> unmaskStream(iterable<string> $chunks, string $vault)
 * @method static list<\Ladumor\Veil\Detection\Finding> scan(string $text)
 * @method static void forget(string $vault)
 * @method static \Ladumor\Veil\Veil extend(string $code, string|\Ladumor\Veil\Contracts\CountryPack $pack)
 * @method static list<\Ladumor\Veil\Contracts\Detector> detectors()
 * @method static \Ladumor\Veil\Contracts\Detector|null detector(string $type)
 * @method static bool isValid(string $type, string $value)
 * @method static bool isAllowed(string $value)
 * @method static list<string> countries()
 * @method static \Ladumor\Veil\Contracts\CountryPack pack(string $code)
 * @method static \Ladumor\Veil\Contracts\Vault vault()
 *
 * @see \Ladumor\Veil\Veil
 */
final class Veil extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Ladumor\Veil\Veil::class;
    }
}
