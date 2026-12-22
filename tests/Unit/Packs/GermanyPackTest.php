<?php

declare(strict_types=1);

use Ladumor\Veil\Checksums\Iso7064Mod11_10;
use Ladumor\Veil\Packs\DE\GermanyPack;
use Ladumor\Veil\Packs\DE\PhoneDetector;
use Ladumor\Veil\Packs\DE\TaxIdDetector;
use Ladumor\Veil\Packs\DE\VatDetector;
use Ladumor\Veil\Tests\Support\Fake;

beforeEach(fn () => $this->veil(['countries' => ['DE']]));

it('exposes its code and detectors', function (): void {
    expect((new GermanyPack)->code())->toBe('DE')
        ->and(array_map(fn ($d) => $d->type(), (new GermanyPack)->detectors()))->toBe(['DE_TAX_ID', 'DE_VAT', 'DE_PHONE']);
});

describe('DE_TAX_ID', function (): void {
    it('finds IdNrs compact and grouped, with German context', function (string $template): void {
        $id = Fake::deTaxId();
        $grouped = substr($id, 0, 2).' '.substr($id, 2, 3).' '.substr($id, 5, 3).' '.substr($id, 8);

        expect(found(sprintf($template, $id))['DE_TAX_ID'] ?? [])->toBe([$id])
            ->and(found(sprintf($template, $grouped))['DE_TAX_ID'] ?? [])->toBe([$grouped]);
    })->with(['Meine Steuer-ID lautet %s.', '%s', 'IdNr: %s', '(%s)']);

    it('scores 1.0 with context and 0.95 without', function (): void {
        $id = Fake::deTaxId();

        expect(detect(new TaxIdDetector, "Steuer-ID {$id}")[0]->confidence)->toBe(1.0)
            ->and(detect(new TaxIdDetector, "nr {$id}")[0]->confidence)->toBe(0.95);
    });

    it('enforces the digit-repetition rule', function (): void {
        $detector = new TaxIdDetector;

        $noRepeat = '1234567890';
        $twoRepeats = '1123456678';
        $fourTimes = '1111234567';
        $threeTimes = '1112345678';

        expect($detector->isValid($noRepeat.Iso7064Mod11_10::checkDigit($noRepeat)))->toBeFalse()
            ->and($detector->isValid($twoRepeats.Iso7064Mod11_10::checkDigit($twoRepeats)))->toBeFalse()
            ->and($detector->isValid($fourTimes.Iso7064Mod11_10::checkDigit($fourTimes)))->toBeFalse()
            ->and($detector->isValid($threeTimes.Iso7064Mod11_10::checkDigit($threeTimes)))->toBeTrue();
    });

    it('rejects bad checksums, a leading 0 and wrong lengths', function (): void {
        $id = Fake::deTaxId();
        $detector = new TaxIdDetector;

        expect($detector->isValid($id))->toBeTrue()
            ->and($detector->isValid(Fake::breakCheck($id)))->toBeFalse()
            ->and($detector->isValid('0'.substr($id, 1)))->toBeFalse()
            ->and($detector->isValid(substr($id, 0, 10)))->toBeFalse()
            ->and($detector->isValid($id.'1'))->toBeFalse();
    });
});

describe('DE_VAT', function (): void {
    it('finds USt-IdNrs', function (): void {
        $vat = Fake::deVat();
        $spaced = 'DE '.substr($vat, 2, 3).' '.substr($vat, 5, 3).' '.substr($vat, 8);

        expect(found("USt-IdNr.: {$vat}")['DE_VAT'] ?? [])->toBe([$vat])
            ->and(found("VAT {$spaced}, ok")['DE_VAT'] ?? [])->toBe([$spaced])
            ->and(detect(new VatDetector, "x {$vat}")[0]->confidence)->toBe(0.95);
    });

    it('rejects bad checksums, a leading 0, wrong lengths and other prefixes', function (): void {
        $vat = Fake::deVat();
        $detector = new VatDetector;

        expect($detector->isValid($vat))->toBeTrue()
            ->and($detector->isValid(Fake::breakCheck($vat)))->toBeFalse()
            ->and($detector->isValid('DE0'.substr($vat, 3)))->toBeFalse()
            ->and($detector->isValid(substr($vat, 0, 10)))->toBeFalse()
            ->and($detector->isValid('AT'.substr($vat, 2)))->toBeFalse();
    });
});

describe('DE_PHONE', function (): void {
    it('finds international and mobile numbers without context', function (string $value): void {
        expect(found("Erreichbar unter: {$value}")['DE_PHONE'] ?? [])->toBe([$value])
            ->and(found("x {$value} y")['DE_PHONE'] ?? [])->toBe([$value]);
    })->with(['+49 30 12345678', '+49 (0)30 1234567', '0049 89 1234567', '+49 151 23456789', '0151 23456789', '0171-2345678', '+4917612345678']);

    it('needs context for national landline numbers', function (): void {
        expect(found('Ref 030 12345678'))->toBe([])
            ->and(found('Tel. 030 12345678')['DE_PHONE'] ?? [])->toBe(['030 12345678'])
            ->and(found('Telefon: 089/1234567')['DE_PHONE'] ?? [])->toBe(['089/1234567']);
    });

    it('rejects too short, too long and dates', function (): void {
        expect((new PhoneDetector)->isValid('+49 30 123'))->toBeFalse()
            ->and((new PhoneDetector)->isValid('+49 30 123456789012'))->toBeFalse()
            ->and(found('Tel. am 01.02.2024'))->toBe([]);
    });
});

it('does not confuse a DE IBAN with a VAT or tax id', function (): void {
    $this->veil(['countries' => ['DE']]);
    $iban = Fake::iban('DE');

    expect(found("IBAN {$iban}"))->toBe(['IBAN' => [$iban]]);
});
