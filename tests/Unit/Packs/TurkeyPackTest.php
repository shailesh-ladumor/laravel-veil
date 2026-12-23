<?php

declare(strict_types=1);

use Ladumor\Veil\Facades\Veil;
use Ladumor\Veil\Packs\TR\TcKimlikDetector;
use Ladumor\Veil\Packs\TR\TurkeyPack;
use Ladumor\Veil\Packs\TR\VknDetector;
use Ladumor\Veil\Tests\Support\Fake;

beforeEach(fn () => $this->veil(['countries' => ['TR']]));

it('exposes its code and detectors', function (): void {
    expect((new TurkeyPack)->code())->toBe('TR')
        ->and(array_map(fn ($d) => $d->type(), (new TurkeyPack)->detectors()))->toBe(['TR_TCKN', 'TR_VKN']);
});

describe('TR_TCKN', function (): void {
    it('finds numbers and scores context higher', function (): void {
        $tckn = Fake::tckn();

        expect(found("x {$tckn}")['TR_TCKN'] ?? [])->toBe([$tckn])
            ->and(detect(new TcKimlikDetector, "T.C. Kimlik No: {$tckn}")[0]->confidence)->toBe(1.0)
            ->and(detect(new TcKimlikDetector, "x {$tckn}")[0]->confidence)->toBe(0.95);
    });

    it('checks both check digits and a leading zero', function (): void {
        $detector = new TcKimlikDetector;

        expect($detector->isValid('10000000146'))->toBeTrue()
            ->and($detector->isValid('10000000147'))->toBeFalse()
            ->and($detector->isValid('10000000156'))->toBeFalse()
            ->and($detector->isValid('01000000146'))->toBeFalse()
            ->and($detector->isValid('1000000014'))->toBeFalse();
    });
});

describe('TR_VKN', function (): void {
    it('needs a context word and checks the last digit', function (): void {
        $vkn = Fake::vkn();

        expect(found("ref {$vkn}"))->toBe([])
            ->and(found("Vergi No: {$vkn}")['TR_VKN'] ?? [])->toBe([$vkn])
            ->and((new VknDetector)->isValid('4540536920'))->toBeTrue()
            ->and((new VknDetector)->isValid('4540536921'))->toBeFalse();
    });
});

it('masks a mixed Turkish message', function (): void {
    $result = Veil::mask('TC Kimlik 10000000146, VKN 4540536920, mail a@b.com', vault: 'tr');

    expect($result->text)->toBe('TC Kimlik <TR_TCKN_1>, VKN <TR_VKN_1>, mail <EMAIL_1>');
});
