<?php

declare(strict_types=1);

use Ladumor\Veil\Facades\Veil;
use Ladumor\Veil\Packs\AU\AbnDetector;
use Ladumor\Veil\Packs\AU\AustraliaPack;
use Ladumor\Veil\Packs\AU\MedicareDetector;
use Ladumor\Veil\Packs\AU\PhoneDetector;
use Ladumor\Veil\Packs\AU\TfnDetector;
use Ladumor\Veil\Tests\Support\Fake;

beforeEach(fn () => $this->veil(['countries' => ['AU']]));

it('exposes its code and detectors', function (): void {
    expect((new AustraliaPack)->code())->toBe('AU')
        ->and(array_map(fn ($d) => $d->type(), (new AustraliaPack)->detectors()))->toBe(['AU_TFN', 'AU_ABN', 'AU_MEDICARE', 'AU_PHONE']);
});

describe('AU_TFN', function (): void {
    it('needs a context word', function (): void {
        $tfn = Fake::tfn();
        $spaced = implode(' ', str_split($tfn, 3));

        expect(found("ref {$tfn}"))->toBe([])
            ->and(found("TFN: {$spaced}")['AU_TFN'] ?? [])->toBe([$spaced])
            ->and(found("tax file number {$tfn}")['AU_TFN'] ?? [])->toBe([$tfn]);
    });

    it('checks the weighted sum', function (): void {
        expect((new TfnDetector)->isValid('123 456 782'))->toBeTrue()
            ->and((new TfnDetector)->isValid('123 456 781'))->toBeFalse()
            ->and((new TfnDetector)->isValid('12345678'))->toBeFalse();
    });
});

describe('AU_ABN', function (): void {
    it('finds the spaced form without context and the bare form with it', function (): void {
        $abn = Fake::abn();
        $bare = str_replace(' ', '', $abn);

        expect(found("x {$abn}")['AU_ABN'] ?? [])->toBe([$abn])
            ->and(found("ref {$bare}"))->toBe([])
            ->and(found("ABN {$bare}")['AU_ABN'] ?? [])->toBe([$bare])
            ->and(detect(new AbnDetector, "ABN {$abn}")[0]->confidence)->toBe(1.0);
    });

    it('checks mod 89', function (): void {
        expect((new AbnDetector)->isValid('51 824 753 556'))->toBeTrue()
            ->and((new AbnDetector)->isValid('51 824 753 557'))->toBeFalse()
            ->and((new AbnDetector)->isValid('01 824 753 556'))->toBeFalse();
    });
});

describe('AU_MEDICARE', function (): void {
    it('needs a context word and accepts the IRN', function (): void {
        $medicare = Fake::medicare();
        $withIrn = "{$medicare}/3";

        expect(found("ref {$medicare}"))->toBe([])
            ->and(found("Medicare: {$medicare}")['AU_MEDICARE'] ?? [])->toBe([$medicare])
            ->and(found("medicare card {$withIrn}")['AU_MEDICARE'] ?? [])->toBe([$withIrn]);
    });

    it('checks the 9th digit and the first digit', function (): void {
        $detector = new MedicareDetector;

        expect($detector->isValid('2123 45670 1'))->toBeTrue()
            ->and($detector->isValid('2123 45670 1/1'))->toBeTrue()
            ->and($detector->isValid('2123 45671 1'))->toBeFalse()
            ->and($detector->isValid('7123 45670 1'))->toBeFalse();
    });
});

describe('AU_PHONE', function (): void {
    it('finds numbers in the usual formats', function (string $number): void {
        expect(found("Call me on {$number} today")['AU_PHONE'] ?? [])->toBe([$number]);
    })->with(['0412 345 678', '0412345678', '+61 412 345 678', '+61412345678', '0061 412 345 678', '(02) 9876 5432', '+61 2 9876 5432', '+61 (0)2 9876 5432']);

    it('scores other landlines 0.5 without a context word', function (): void {
        expect(detect(new PhoneDetector, 'x 02 9876 5432')[0]->confidence)->toBe(0.5)
            ->and(found('ph 02 9876 5432')['AU_PHONE'] ?? [])->toBe(['02 9876 5432']);
    });

    it('rejects unknown area codes and wrong lengths', function (string $number): void {
        expect((new PhoneDetector)->isValid($number))->toBeFalse();
    })->with(['05 9876 5432', '0412 345 67', '0412 345 6789', '1300 123 456']);
});

it('masks a mixed Australian message', function (): void {
    $result = Veil::mask('TFN 123 456 782, ABN 51 824 753 556, Medicare 2123 45670 1, mail a@b.com', vault: 'au');

    expect($result->text)->toBe('TFN <AU_TFN_1>, ABN <AU_ABN_1>, Medicare <AU_MEDICARE_1>, mail <EMAIL_1>');
});
