<?php

declare(strict_types=1);

use Ladumor\Veil\Facades\Veil;
use Ladumor\Veil\Packs\MX\CurpDetector;
use Ladumor\Veil\Packs\MX\MexicoPack;
use Ladumor\Veil\Packs\MX\PhoneDetector;
use Ladumor\Veil\Packs\MX\RfcDetector;
use Ladumor\Veil\Tests\Support\Fake;

beforeEach(fn () => $this->veil(['countries' => ['MX']]));

it('exposes its code and detectors', function (): void {
    expect((new MexicoPack)->code())->toBe('MX')
        ->and(array_map(fn ($d) => $d->type(), (new MexicoPack)->detectors()))->toBe(['MX_CURP', 'MX_RFC', 'MX_PHONE']);
});

describe('MX_CURP', function (): void {
    it('finds codes and scores context higher', function (): void {
        $curp = Fake::curp();

        expect(found("Mi CURP es {$curp}.")['MX_CURP'] ?? [])->toBe([$curp])
            ->and(detect(new CurpDetector, "CURP {$curp}")[0]->confidence)->toBe(1.0)
            ->and(detect(new CurpDetector, "x {$curp}")[0]->confidence)->toBe(0.95);
    });

    it('checks the digit, the date and the state', function (): void {
        $detector = new CurpDetector;

        expect($detector->isValid('BOXW310820HNERXN09'))->toBeTrue()
            ->and($detector->isValid('BOXW310820HNERXN08'))->toBeFalse()
            ->and($detector->isValid('BOXW311320HNERXN0'.CurpDetector::checkDigit('BOXW311320HNERXN0')))->toBeFalse()
            ->and($detector->isValid('BOXW310820HZZRXN0'.CurpDetector::checkDigit('BOXW310820HZZRXN0')))->toBeFalse();
    });
});

describe('MX_RFC', function (): void {
    it('scores a correct check digit higher', function (): void {
        $rfc = Fake::rfc();

        expect(found("x {$rfc}")['MX_RFC'] ?? [])->toBe([$rfc])
            ->and(detect(new RfcDetector, 'x GODE561231GR8')[0]->confidence)->toBe(0.95)
            ->and(detect(new RfcDetector, 'RFC GODE561231GR8')[0]->confidence)->toBe(1.0)
            ->and(detect(new RfcDetector, 'x GODE561231GR9')[0]->confidence)->toBe(0.6)
            ->and(detect(new RfcDetector, 'RFC GODE561231GR9')[0]->confidence)->toBe(0.85);
    });

    it('accepts companies and rejects bad dates', function (): void {
        $detector = new RfcDetector;

        expect($detector->isValid('MAB9307148T4'))->toBeTrue()
            ->and($detector->isValid('GODE561331GR8'))->toBeFalse()
            ->and($detector->isValid('GODE561200GR8'))->toBeFalse()
            ->and($detector->isValid('GO561231GR8'))->toBeFalse();
    });

    it('is not found inside a CURP', function (): void {
        expect(found('x '.Fake::curp()))->not->toHaveKey('MX_RFC');
    });
});

describe('MX_PHONE', function (): void {
    it('finds numbers with +52 without a context word', function (string $number): void {
        expect(found("Márcame al {$number} hoy")['MX_PHONE'] ?? [])->toBe([$number]);
    })->with(['+52 55 1234 5678', '+525512345678', '+52 1 55 1234 5678', '0052 33 1234 5678', '+52 (55) 1234-5678', '+52 998 123 4567']);

    it('needs a context word for national numbers', function (): void {
        expect(detect(new PhoneDetector, 'x 55 1234 5678')[0]->confidence)->toBe(0.5)
            ->and(found('x 55 1234 5678'))->toBe([])
            ->and(found('celular 55 1234 5678')['MX_PHONE'] ?? [])->toBe(['55 1234 5678']);
    });

    it('rejects wrong lengths', function (string $number): void {
        expect((new PhoneDetector)->isValid($number))->toBeFalse();
    })->with(['+52 55 1234 567', '05 1234 5678']);
});

it('masks a mixed Mexican message', function (): void {
    $result = Veil::mask('CURP BOXW310820HNERXN09, RFC GODE561231GR8, cel +52 55 1234 5678, mail a@b.com', vault: 'mx');

    expect($result->text)->toBe('CURP <MX_CURP_1>, RFC <MX_RFC_1>, cel <MX_PHONE_1>, mail <EMAIL_1>');
});
