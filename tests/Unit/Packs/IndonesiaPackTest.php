<?php

declare(strict_types=1);

use Ladumor\Veil\Facades\Veil;
use Ladumor\Veil\Packs\ID\IndonesiaPack;
use Ladumor\Veil\Packs\ID\NikDetector;
use Ladumor\Veil\Packs\ID\NpwpDetector;
use Ladumor\Veil\Packs\ID\PhoneDetector;
use Ladumor\Veil\Tests\Support\Fake;

beforeEach(fn () => $this->veil(['countries' => ['ID']]));

it('exposes its code and detectors', function (): void {
    expect((new IndonesiaPack)->code())->toBe('ID')
        ->and(array_map(fn ($d) => $d->type(), (new IndonesiaPack)->detectors()))->toBe(['ID_NIK', 'ID_NPWP', 'ID_PHONE']);
});

describe('ID_NIK', function (): void {
    it('needs a context word', function (): void {
        $nik = Fake::nik();

        expect(found("order {$nik}"))->toBe([])
            ->and(found("NIK: {$nik}")['ID_NIK'] ?? [])->toBe([$nik])
            ->and(found("nomor KTP saya {$nik}")['ID_NIK'] ?? [])->toBe([$nik])
            ->and(detect(new NikDetector, "NIK {$nik}")[0]->confidence)->toBe(0.85);
    });

    it('accepts women (day + 40) and every province code', function (string $province): void {
        $nik = $province.substr(Fake::nik(female: true), 2);

        expect((new NikDetector)->isValid($nik))->toBeTrue();
    })->with(NikDetector::PROVINCE_CODES);

    it('rejects unknown provinces, zero codes, impossible dates, zero serials and wrong lengths', function (string $value): void {
        expect((new NikDetector)->isValid($value))->toBeFalse()
            ->and(found("NIK {$value}"))->toBe([]);
    })->with([
        'province 20' => '2001014101900001',
        'regency 00' => '3200014101900001',
        'district 00' => '3201004101900001',
        'day 32' => '3201013201900001',
        'day 72' => '3201017201900001',
        'month 13' => '3201010113900001',
        '30 February' => '3201013002900001',
        'serial 0000' => '3201014101900000',
        '15 digits' => '320101410190000',
    ]);

    it('accepts 29 February', function (): void {
        expect((new NikDetector)->isValid('3201012902000001'))->toBeTrue();
    });
});

describe('ID_NPWP', function (): void {
    it('finds dotted numbers without a context word', function (): void {
        $npwp = Fake::npwp();

        expect(found("terdaftar {$npwp}")['ID_NPWP'] ?? [])->toBe([$npwp])
            ->and(detect(new NpwpDetector, "x {$npwp}")[0]->confidence)->toBe(0.95)
            ->and(detect(new NpwpDetector, "NPWP {$npwp}")[0]->confidence)->toBe(1.0);
    });

    it('needs a context word for bare 15 and 16 digit forms', function (): void {
        $bare = str_replace(['.', '-'], '', Fake::npwp());

        expect(found("ref {$bare}"))->toBe([])
            ->and(found("NPWP {$bare}")['ID_NPWP'] ?? [])->toBe([$bare])
            ->and(found("NPWP 0{$bare}")['ID_NPWP'] ?? [])->toBe(["0{$bare}"]);
    });

    it('checks the Luhn digit', function (): void {
        $detector = new NpwpDetector;

        expect($detector->isValid('01.234.567.4-901.000'))->toBeTrue()
            ->and($detector->isValid('01.234.567.5-901.000'))->toBeFalse()
            ->and($detector->isValid('00.000.000.0-000.000'))->toBeFalse()
            ->and($detector->isValid('11234567490100000'))->toBeFalse();
    });
});

describe('ID_PHONE', function (): void {
    it('finds mobiles in the usual formats', function (string $number): void {
        expect(found("Hubungi saya di {$number} ya")['ID_PHONE'] ?? [])->toBe([$number]);
    })->with(['+62 812-3456-7890', '+6281234567890', '0062 812 3456 7890', '0812 3456 7890', '0812-3456-789', '081234567890', '+62 821 1234 5678']);

    it('scores 0.85 with a context word', function (): void {
        expect(detect(new PhoneDetector, 'No HP: 0812 3456 7890')[0]->confidence)->toBe(0.85)
            ->and(detect(new PhoneDetector, 'x 0812 3456 7890')[0]->confidence)->toBe(0.7);
    });

    it('rejects landlines, 080 and wrong lengths', function (string $number): void {
        expect((new PhoneDetector)->isValid($number))->toBeFalse();
    })->with(['021 1234 5678', '0801 2345 6789', '0812 345', '0812 3456 7890 123']);
});

it('masks a mixed Indonesian message', function (): void {
    $nik = Fake::nik();
    $npwp = Fake::npwp();

    $result = Veil::mask("NIK {$nik}, NPWP {$npwp}, mail a@b.com", vault: 'id');

    expect($result->text)->toBe('NIK <ID_NIK_1>, NPWP <ID_NPWP_1>, mail <EMAIL_1>');
});
