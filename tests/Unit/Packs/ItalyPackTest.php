<?php

declare(strict_types=1);

use Ladumor\Veil\Checksums\Luhn;
use Ladumor\Veil\Facades\Veil;
use Ladumor\Veil\Packs\IT\CodiceFiscaleDetector;
use Ladumor\Veil\Packs\IT\ItalyPack;
use Ladumor\Veil\Packs\IT\PartitaIvaDetector;
use Ladumor\Veil\Packs\IT\PhoneDetector;
use Ladumor\Veil\Tests\Support\Fake;

beforeEach(fn () => $this->veil(['countries' => ['IT']]));

it('exposes its code and detectors', function (): void {
    expect((new ItalyPack)->code())->toBe('IT')
        ->and(array_map(fn ($d) => $d->type(), (new ItalyPack)->detectors()))->toBe(['IT_CODICE_FISCALE', 'IT_PARTITA_IVA', 'IT_PHONE']);
});

describe('IT_CODICE_FISCALE', function (): void {
    it('finds codes in either case', function (): void {
        $code = Fake::codiceFiscale();

        expect(found("Il mio codice fiscale è {$code}.")['IT_CODICE_FISCALE'] ?? [])->toBe([$code])
            ->and(found('x '.strtolower($code))['IT_CODICE_FISCALE'] ?? [])->toBe([strtolower($code)])
            ->and(found('x '.Fake::codiceFiscale(female: true)))->toHaveKey('IT_CODICE_FISCALE')
            ->and(detect(new CodiceFiscaleDetector, "CF {$code}")[0]->confidence)->toBe(1.0);
    });

    it('checks the letter, the day and the omocodia letters', function (): void {
        $detector = new CodiceFiscaleDetector;
        $omocodia = 'RSSMRA85T10A56'.'N';

        expect($detector->isValid('RSSMRA85T10A562S'))->toBeTrue()
            ->and($detector->isValid('RSSMRA85T10A562T'))->toBeFalse()
            ->and($detector->isValid('RSSMRA85T35A562'.CodiceFiscaleDetector::checkLetter('RSSMRA85T35A562')))->toBeFalse()
            ->and($detector->isValid($omocodia.CodiceFiscaleDetector::checkLetter($omocodia)))->toBeTrue()
            ->and($detector->isValid('RSSMRA85T10A562'))->toBeFalse();
    });
});

describe('IT_PARTITA_IVA', function (): void {
    it('needs a context word or the IT prefix', function (): void {
        $iva = Fake::partitaIva();

        expect(found("ref {$iva}"))->not->toHaveKey('IT_PARTITA_IVA')
            ->and(found("P.IVA {$iva}")['IT_PARTITA_IVA'] ?? [])->toBe([$iva])
            ->and(found("x IT{$iva}")['IT_PARTITA_IVA'] ?? [])->toBe(["IT{$iva}"]);
    });

    it('checks Luhn and the tax office', function (): void {
        $detector = new PartitaIvaDetector;

        expect($detector->isValid('00743110157'))->toBeTrue()
            ->and($detector->isValid('IT00743110157'))->toBeTrue()
            ->and($detector->isValid('00743110158'))->toBeFalse()
            ->and($detector->isValid('00000001231'))->toBeFalse()
            ->and($detector->isValid('1234567'.'500'.Luhn::checkCharacter('1234567500')))->toBeFalse();
    });
});

describe('IT_PHONE', function (): void {
    it('finds numbers in the usual formats', function (string $number): void {
        expect(found("Chiamami al {$number} domani")['IT_PHONE'] ?? [])->toBe([$number]);
    })->with(['+39 312 345 6789', '+393123456789', '0039 312 345 6789', '312 345 6789', '06 1234 5678', '+39 06 1234 5678', '02-1234-5678']);

    it('scores by format', function (): void {
        expect(detect(new PhoneDetector, 'x +39 312 345 6789')[0]->confidence)->toBe(0.7)
            ->and(detect(new PhoneDetector, 'x 312 345 6789')[0]->confidence)->toBe(0.6)
            ->and(detect(new PhoneDetector, 'x 3123456789')[0]->confidence)->toBe(0.5)
            ->and(detect(new PhoneDetector, 'cellulare 3123456789')[0]->confidence)->toBe(0.85);
    });

    it('rejects numbers that are not mobiles or landlines', function (string $number): void {
        expect((new PhoneDetector)->isValid($number))->toBeFalse();
    })->with(['+39 512 345 6789', '312 34', '+1 312 345 6789']);
});

it('masks a mixed Italian message', function (): void {
    $result = Veil::mask('CF RSSMRA85T10A562S, P.IVA 00743110157, tel +39 312 345 6789, mail a@b.com', vault: 'it');

    expect($result->text)->toBe('CF <IT_CODICE_FISCALE_1>, P.IVA <IT_PARTITA_IVA_1>, tel <IT_PHONE_1>, mail <EMAIL_1>');
});
