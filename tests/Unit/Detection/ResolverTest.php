<?php

declare(strict_types=1);

use Ladumor\Veil\Detection\Finding;
use Ladumor\Veil\Detection\Resolver;

it('keeps the longer span on overlap', function (): void {
    $short = new Finding('IN_PAN', 'ABCPE1234F', 2, 12, 0.85);
    $long = new Finding('IN_GSTIN', '27ABCPE1234F1Z5', 0, 15, 0.95);

    expect((new Resolver)->resolve([$short, $long]))->toBe([$long]);
});

it('keeps the higher confidence on equal length', function (): void {
    $low = new Finding('A', '1234567890', 0, 10, 0.6);
    $high = new Finding('B', '1234567890', 0, 10, 0.9);

    expect((new Resolver)->resolve([$low, $high]))->toBe([$high]);
});

it('drops findings below the minimum confidence and sorts by position', function (): void {
    $a = new Finding('A', 'x', 10, 11, 0.9);
    $b = new Finding('B', 'y', 0, 1, 0.9);
    $c = new Finding('C', 'z', 5, 6, 0.4);

    expect((new Resolver)->resolve([$a, $b, $c], 0.6))->toBe([$b, $a]);
});

it('keeps adjacent, non-overlapping findings', function (): void {
    $a = new Finding('A', 'ab', 0, 2, 0.9);
    $b = new Finding('B', 'cd', 2, 4, 0.9);

    expect((new Resolver)->resolve([$b, $a]))->toBe([$a, $b]);
});

it('refuses empty spans', function (): void {
    new Finding('A', '', 3, 3, 1.0);
})->throws(InvalidArgumentException::class);

it('serialises to an array', function (): void {
    $finding = new Finding('EMAIL', 'a@b.co', 0, 6, 0.95);

    expect($finding->toArray())->toBe(['type' => 'EMAIL', 'value' => 'a@b.co', 'start' => 0, 'end' => 6, 'confidence' => 0.95])
        ->and(json_encode($finding))->toBe('{"type":"EMAIL","value":"a@b.co","start":0,"end":6,"confidence":0.95}')
        ->and($finding->withConfidence(0.5)->confidence)->toBe(0.5);
});
