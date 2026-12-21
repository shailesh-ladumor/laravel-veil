<?php

declare(strict_types=1);

use Veil\Contracts\Detector;
use Veil\Detection\Finding;
use Veil\Tests\Support\Fake;
use Veil\Tests\TestCase;

uses(TestCase::class)->beforeEach(fn () => Fake::seed())->in(__DIR__);

/**
 * Scan with the app's Veil and return [type => [values]].
 *
 * @return array<string, list<string>>
 */
function found(string $text): array
{
    $out = [];

    foreach (app(Veil\Veil::class)->scan($text) as $finding) {
        $out[$finding->type][] = $finding->value;
    }

    return $out;
}

/**
 * @return list<string>
 */
function foundTypes(string $text): array
{
    return array_keys(found($text));
}

/**
 * Raw findings of one detector, with confidence.
 *
 * @return list<Finding>
 */
function detect(Detector $detector, string $text): array
{
    return [...$detector->detect($text)];
}
