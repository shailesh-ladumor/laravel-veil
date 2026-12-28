<?php

declare(strict_types=1);

use Ladumor\Veil\Facades\Veil;
use Ladumor\Veil\Packs\CA\BusinessNumberDetector;
use Ladumor\Veil\Packs\CA\CanadaPack;
use Ladumor\Veil\Packs\CA\PhoneDetector;
use Ladumor\Veil\Packs\CA\SinDetector;
use Ladumor\Veil\Tests\Support\Fake;

beforeEach(fn () => $this->veil(['countries' => ['CA']]));

it('exposes its code and detectors', function (): void {
    expect((new CanadaPack)->code())->toBe('CA')
        ->and(array_map(fn ($d) => $d->type(), (new CanadaPack)->detectors()))->toBe(['CA_SIN', 'CA_BN', 'CA_PHONE']);
});

describe('CA_SIN', function (): void {
    it('needs a context word', function (): void {
        $sin = Fake::sin();
        $dashed = str_replace(' ', '-', $sin);

        expect(found("ref {$sin}"))->toBe([])
            ->and(found("SIN: {$sin}")['CA_SIN'] ?? [])->toBe([$sin])
            ->and(found("social insurance number {$dashed}")['CA_SIN'] ?? [])->toBe([$dashed]);
    });

    it('checks Luhn and the first digit', function (): void {
        $detector = new SinDetector;

        expect($detector->isValid('130 692 544'))->toBeTrue()
            ->and($detector->isValid('130 692 545'))->toBeFalse()
            ->and($detector->isValid('046 454 286'))->toBeFalse()
            ->and($detector->isValid('130-692 544'))->toBeFalse();
    });
});

describe('CA_BN', function (): void {
    it('finds a BN with a program account, and a bare BN with context', function (): void {
        $bn = Fake::businessNumber();
        $bare = substr($bn, 0, 9);

        expect(found("x {$bn}")['CA_BN'] ?? [])->toBe([$bn])
            ->and(found("ref {$bare}"))->toBe([])
            ->and(found("business number {$bare}")['CA_BN'] ?? [])->toBe([$bare]);
    });

    it('checks Luhn', function (): void {
        expect((new BusinessNumberDetector)->isValid('123456782 RT0001'))->toBeTrue()
            ->and((new BusinessNumberDetector)->isValid('123456783 RT0001'))->toBeFalse()
            ->and((new BusinessNumberDetector)->isValid('123456782 XT0001'))->toBeFalse();
    });
});

describe('CA_PHONE', function (): void {
    it('finds numbers with Canadian area codes', function (string $number): void {
        expect(found("Call me at {$number} today")['CA_PHONE'] ?? [])->toBe([$number]);
    })->with(['(416) 555-0123', '416-555-0123', '416.555.0123', '+1 604 555 0123', '1-514-555-0123']);

    it('ignores other area codes and needs context for bare digits', function (): void {
        expect((new PhoneDetector)->isValid('(212) 555-0123'))->toBeFalse()
            ->and((new PhoneDetector)->isValid('(416) 155-0123'))->toBeFalse()
            ->and(found('x 4165550123'))->toBe([])
            ->and(found('phone 4165550123')['CA_PHONE'] ?? [])->toBe(['4165550123']);
    });
});

it('masks a mixed Canadian message', function (): void {
    $result = Veil::mask('SIN 130 692 544, BN 123456782 RT0001, call (416) 555-0123, mail a@b.com', vault: 'ca');

    expect($result->text)->toBe('SIN <CA_SIN_1>, BN <CA_BN_1>, call <CA_PHONE_1>, mail <EMAIL_1>');
});
