<?php

declare(strict_types=1);

namespace Veil\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Veil\Detection\MaskResult mask(string $text, ?string $vault = null, ?string $mode = null)
 * @method static string unmask(string $text, string $vault)
 * @method static list<\Veil\Detection\Finding> scan(string $text)
 * @method static void forget(string $vault)
 * @method static \Veil\Veil extend(string $code, string|\Veil\Contracts\CountryPack $pack)
 * @method static list<\Veil\Contracts\Detector> detectors()
 * @method static \Veil\Contracts\Detector|null detector(string $type)
 * @method static bool isValid(string $type, string $value)
 * @method static list<string> countries()
 * @method static \Veil\Contracts\CountryPack pack(string $code)
 * @method static \Veil\Contracts\Vault vault()
 *
 * @see \Veil\Veil
 */
final class Veil extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Veil\Veil::class;
    }
}
