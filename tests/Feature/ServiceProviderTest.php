<?php

declare(strict_types=1);
use Ladumor\Veil\Packs\IN\IndiaPack;

it('merges the package config', function (): void {
    expect(config('veil.mode'))->toBe('tokenize')
        ->and(config('veil.countries'))->toBe(['IN', 'US', 'DE']);
});

it('keeps built-in packs available when an older published config does not list them', function (): void {
    $veil = $this->veil(['countries' => ['GB', 'BR', 'ID', 'FR', 'NL', 'TR', 'AU', 'ES', 'IT', 'CA', 'MX'], 'packs' => ['IN' => IndiaPack::class]]);

    expect($veil->countries())->toBe(['GB', 'BR', 'ID', 'FR', 'NL', 'TR', 'AU', 'ES', 'IT', 'CA', 'MX'])
        ->and(array_map(fn ($f) => $f->type, $veil->scan('NI number AB 12 34 56 C, CPF 123.456.789-09')))->toBe(['GB_NINO', 'BR_CPF'])
        ->and($veil->isValid('ID_NPWP', '01.234.567.4-901.000'))->toBeTrue();
});
