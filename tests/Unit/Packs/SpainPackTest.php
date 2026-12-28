<?php

declare(strict_types=1);

use Ladumor\Veil\Facades\Veil;
use Ladumor\Veil\Packs\ES\CifDetector;
use Ladumor\Veil\Packs\ES\DniDetector;
use Ladumor\Veil\Packs\ES\NieDetector;
use Ladumor\Veil\Packs\ES\PhoneDetector;
use Ladumor\Veil\Packs\ES\SpainPack;
use Ladumor\Veil\Tests\Support\Fake;

beforeEach(fn () => $this->veil(['countries' => ['ES']]));

it('exposes its code and detectors', function (): void {
    expect((new SpainPack)->code())->toBe('ES')
        ->and(array_map(fn ($d) => $d->type(), (new SpainPack)->detectors()))->toBe(['ES_DNI', 'ES_NIE', 'ES_CIF', 'ES_PHONE']);
});

describe('ES_DNI', function (): void {
    it('finds numbers in the usual formats', function (): void {
        $dni = Fake::dni();
        $dotted = substr($dni, 0, 2).'.'.substr($dni, 2, 3).'.'.substr($dni, 5, 3).'-'.$dni[8];

        expect(found("Mi DNI es {$dni}.")['ES_DNI'] ?? [])->toBe([$dni])
            ->and(found("x {$dotted}")['ES_DNI'] ?? [])->toBe([$dotted])
            ->and(found('x '.strtolower($dni))['ES_DNI'] ?? [])->toBe([strtolower($dni)])
            ->and(detect(new DniDetector, "DNI {$dni}")[0]->confidence)->toBe(1.0)
            ->and(detect(new DniDetector, "x {$dni}")[0]->confidence)->toBe(0.95);
    });

    it('checks the letter', function (): void {
        expect((new DniDetector)->isValid('12345678Z'))->toBeTrue()
            ->and((new DniDetector)->isValid('12345678A'))->toBeFalse()
            ->and((new DniDetector)->isValid('1234567Z'))->toBeFalse();
    });
});

describe('ES_NIE', function (): void {
    it('finds numbers and checks the letter', function (): void {
        $nie = Fake::nie();
        $dashed = $nie[0].'-'.substr($nie, 1, 7).'-'.$nie[8];

        expect(found("NIE {$nie}")['ES_NIE'] ?? [])->toBe([$nie])
            ->and(found("x {$dashed}")['ES_NIE'] ?? [])->toBe([$dashed])
            ->and((new NieDetector)->isValid('X1234567L'))->toBeTrue()
            ->and((new NieDetector)->isValid('X1234567M'))->toBeFalse()
            ->and((new NieDetector)->isValid('W1234567L'))->toBeFalse();
    });
});

describe('ES_CIF', function (): void {
    it('needs a context word', function (): void {
        $cif = Fake::cif();

        expect(found("ref {$cif}"))->toBe([])
            ->and(found("CIF: {$cif}")['ES_CIF'] ?? [])->toBe([$cif]);
    });

    it('checks the digit or letter for the organisation type', function (): void {
        $detector = new CifDetector;

        expect($detector->isValid('B12345674'))->toBeTrue()
            ->and($detector->isValid('B12345675'))->toBeFalse()
            ->and($detector->isValid('Q2826000H'))->toBeTrue()
            ->and($detector->isValid('Q28260008'))->toBeFalse()
            ->and($detector->isValid('A1234567D'))->toBeFalse()
            ->and($detector->isValid('G1234567D'))->toBeTrue()
            ->and($detector->isValid('G12345674'))->toBeTrue();
    });
});

describe('ES_PHONE', function (): void {
    it('finds numbers with +34 without a context word', function (string $number): void {
        expect(found("Llámame al {$number} mañana")['ES_PHONE'] ?? [])->toBe([$number]);
    })->with(['+34 612 345 678', '+34612345678', '0034 612 34 56 78', '+34 91 123 45 67']);

    it('needs a context word for national numbers', function (): void {
        expect(detect(new PhoneDetector, 'x 612 34 56 78')[0]->confidence)->toBe(0.5)
            ->and(found('pedido 612345678'))->toBe([])
            ->and(found('móvil 612 34 56 78')['ES_PHONE'] ?? [])->toBe(['612 34 56 78']);
    });

    it('rejects freephone, premium and wrong lengths', function (string $number): void {
        expect((new PhoneDetector)->isValid($number))->toBeFalse();
    })->with(['900 123 456', '+34 803 123 456', '612 345 67', '512 345 678']);
});

it('masks a mixed Spanish message', function (): void {
    $result = Veil::mask('DNI 12345678Z, NIE X1234567L, tel +34 612 345 678, mail a@b.com', vault: 'es');

    expect($result->text)->toBe('DNI <ES_DNI_1>, NIE <ES_NIE_1>, tel <ES_PHONE_1>, mail <EMAIL_1>');
});
