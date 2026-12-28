<?php

declare(strict_types=1);

use Ladumor\Veil\Facades\Veil;
use Ladumor\Veil\Packs\FR\FrancePack;
use Ladumor\Veil\Packs\FR\NirDetector;
use Ladumor\Veil\Packs\FR\PhoneDetector;
use Ladumor\Veil\Packs\FR\SirenDetector;
use Ladumor\Veil\Packs\FR\SiretDetector;
use Ladumor\Veil\Tests\Support\Fake;

beforeEach(fn () => $this->veil(['countries' => ['FR']]));

it('exposes its code and detectors', function (): void {
    expect((new FrancePack)->code())->toBe('FR')
        ->and(array_map(fn ($d) => $d->type(), (new FrancePack)->detectors()))->toBe(['FR_NIR', 'FR_SIRET', 'FR_SIREN', 'FR_PHONE']);
});

describe('FR_NIR', function (): void {
    it('finds spaced and compact numbers', function (): void {
        $nir = Fake::nir();
        $spaced = implode(' ', [$nir[0], substr($nir, 1, 2), substr($nir, 3, 2), substr($nir, 5, 2), substr($nir, 7, 3), substr($nir, 10, 3), substr($nir, 13)]);

        expect(found("Mon numéro de sécurité sociale : {$spaced}.")['FR_NIR'] ?? [])->toBe([$spaced])
            ->and(found("x {$nir}")['FR_NIR'] ?? [])->toBe([$nir])
            ->and(detect(new NirDetector, "carte Vitale {$nir}")[0]->confidence)->toBe(1.0)
            ->and(detect(new NirDetector, "x {$nir}")[0]->confidence)->toBe(0.95);
    });

    it('accepts the Corsican departments 2A and 2B', function (string $department): void {
        expect((new NirDetector)->isValid(Fake::nir($department)))->toBeTrue();
    })->with(['2A', '2B']);

    it('rejects a wrong key, a wrong first digit and wrong lengths', function (): void {
        $detector = new NirDetector;

        expect($detector->isValid('2 95 10 99 126 111 93'))->toBeTrue()
            ->and($detector->isValid('2 95 10 99 126 111 94'))->toBeFalse()
            ->and($detector->isValid('5 95 10 99 126 111 93'))->toBeFalse()
            ->and($detector->isValid('2951099126111'))->toBeFalse();
    });
});

describe('FR_SIREN and FR_SIRET', function (): void {
    it('need a context word', function (): void {
        $siren = Fake::siren();
        $siret = Fake::siret();

        expect(found("ref {$siren}"))->toBe([])
            ->and(found("SIREN : {$siren}")['FR_SIREN'] ?? [])->toBe([$siren])
            ->and(found("SIRET {$siret}"))->toBe(['FR_SIRET' => [$siret]]);
    });

    it('reports a spaced SIRET as the SIRET only', function (): void {
        expect(found('SIRET 732 829 320 00074'))->toBe(['FR_SIRET' => ['732 829 320 00074']]);
    });

    it('checks Luhn, and the La Poste exception', function (): void {
        expect((new SirenDetector)->isValid('732 829 320'))->toBeTrue()
            ->and((new SirenDetector)->isValid('732 829 321'))->toBeFalse()
            ->and((new SiretDetector)->isValid('73282932000074'))->toBeTrue()
            ->and((new SiretDetector)->isValid('73282932000075'))->toBeFalse()
            ->and((new SiretDetector)->isValid('35600000000056'))->toBeTrue()
            ->and((new SiretDetector)->isValid('35600000000057'))->toBeFalse();
    });
});

describe('FR_PHONE', function (): void {
    it('finds numbers in the usual formats', function (string $number): void {
        expect(found("Appelez-moi au {$number} demain")['FR_PHONE'] ?? [])->toBe([$number]);
    })->with(['06 12 34 56 78', '06.12.34.56.78', '06-12-34-56-78', '0612345678', '+33 6 12 34 56 78', '+33612345678', '0033 6 12 34 56 78', '+33 (0)1 23 45 67 89', '01 23 45 67 89']);

    it('scores a bare run of landline digits 0.5', function (): void {
        expect(detect(new PhoneDetector, 'x 0123456789')[0]->confidence)->toBe(0.5)
            ->and(found('x 0123456789'))->toBe([])
            ->and(found('tél 0123456789')['FR_PHONE'] ?? [])->toBe(['0123456789']);
    });

    it('rejects premium numbers, mixed separators and wrong lengths', function (string $number): void {
        expect((new PhoneDetector)->isValid($number))->toBeFalse();
    })->with(['08 00 12 34 56', '06 12 34.56 78', '06 12 34 56', '06 12 34 56 78 90', '+33 0 12 34 56 78']);
});

it('masks a mixed French message', function (): void {
    $nir = Fake::nir();

    $result = Veil::mask("NIR {$nir}, SIRET 732 829 320 00074, mail a@b.com", vault: 'fr');

    expect($result->text)->toBe('NIR <FR_NIR_1>, SIRET <FR_SIRET_1>, mail <EMAIL_1>');
});
