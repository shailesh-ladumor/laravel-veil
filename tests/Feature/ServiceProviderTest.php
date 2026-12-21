<?php

declare(strict_types=1);

it('merges the package config', function (): void {
    expect(config('veil.mode'))->toBe('tokenize')
        ->and(config('veil.countries'))->toBe(['IN', 'US', 'DE']);
});
