<?php

declare(strict_types=1);

use Ladumor\Veil\Facades\Veil;
use Ladumor\Veil\Packs\TR\PhoneDetector;
use Ladumor\Veil\Packs\TR\TcKimlikDetector;
use Ladumor\Veil\Packs\TR\TurkeyPack;
use Ladumor\Veil\Packs\TR\VknDetector;
use Ladumor\Veil\Tests\Support\Fake;

beforeEach(fn () => $this->veil(['countries' => ['TR']]));

it('exposes its code and detectors', function (): void {
    expect((new TurkeyPack)->code())->toBe('TR')
        ->and(array_map(fn ($d) => $d->type(), (new TurkeyPack)->detectors()))->toBe(['TR_TCKN', 'TR_VKN', 'TR_PHONE']);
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

describe('TR_PHONE', function (): void {
    it('finds numbers in the usual formats', function (string $number): void {
        expect(found("Beni {$number} numaradan arayın")['TR_PHONE'] ?? [])->toBe([$number]);
    })->with(['0532 123 45 67', '05321234567', '0 (532) 123 45 67', '(0532) 123 45 67', '+90 532 123 45 67', '+905321234567', '0090 532 123 45 67', '0212 123 45 67']);

    it('scores landlines 0.5 without a context word', function (): void {
        expect(detect(new PhoneDetector, 'x (0212) 123 45 67')[0]->confidence)->toBe(0.5)
            ->and(detect(new PhoneDetector, 'x 0532 123 45 67')[0]->confidence)->toBe(0.7)
            ->and(detect(new PhoneDetector, 'Tel: 0212 123 45 67')[0]->confidence)->toBe(0.85);
    });

    it('rejects unknown prefixes and wrong lengths', function (string $number): void {
        expect((new PhoneDetector)->isValid($number))->toBeFalse();
    })->with(['0632 123 45 67', '0800 123 45 67', '0532 123 45 6', '0532 123 45 678']);
});

it('masks a mixed Turkish message', function (): void {
    $result = Veil::mask('TC Kimlik 10000000146, VKN 4540536920, mail a@b.com', vault: 'tr');

    expect($result->text)->toBe('TC Kimlik <TR_TCKN_1>, VKN <TR_VKN_1>, mail <EMAIL_1>');
});
