<?php

declare(strict_types=1);

use Ladumor\Veil\Facades\Veil;
use Ladumor\Veil\Packs\GB\NinoDetector;
use Ladumor\Veil\Packs\GB\SortCodeDetector;
use Ladumor\Veil\Packs\GB\UnitedKingdomPack;
use Ladumor\Veil\Packs\GB\UtrDetector;
use Ladumor\Veil\Tests\Support\Fake;

beforeEach(fn () => $this->veil(['countries' => ['GB']]));

it('exposes its code and detectors', function (): void {
    expect((new UnitedKingdomPack)->code())->toBe('GB')
        ->and(array_map(fn ($d) => $d->type(), (new UnitedKingdomPack)->detectors()))->toBe(['GB_NINO', 'GB_UTR', 'GB_SORT_CODE']);
});

describe('GB_NINO', function (): void {
    it('finds spaced and compact numbers', function (string $template): void {
        $nino = Fake::nino();
        $value = sprintf($template, $nino, str_replace(' ', '', $nino));

        expect(found("My NI number is {$value}, thanks")['GB_NINO'] ?? [])->toBe([$value]);
    })->with(['spaced' => '%1$s', 'compact' => '%2$s']);

    it('scores 0.85 with a context word and 0.7 without', function (): void {
        $nino = Fake::nino();

        expect(detect(new NinoDetector, "National Insurance {$nino}")[0]->confidence)->toBe(0.85)
            ->and(detect(new NinoDetector, "ref {$nino}")[0]->confidence)->toBe(0.7);
    });

    it('rejects letters that are never used, unused prefixes, bad suffixes and lowercase', function (string $value): void {
        expect((new NinoDetector)->isValid($value))->toBeFalse()
            ->and(found("NI number {$value}"))->toBe([]);
    })->with(['QQ 12 34 56 C', 'DA123456A', 'AD123456A', 'AO123456A', 'GB123456A', 'NK123456A', 'ZZ123456A', 'AB123456E', 'AB12345A', 'ab123456a']);

    it('accepts a valid number', function (): void {
        expect((new NinoDetector)->isValid('AB 12 34 56 C'))->toBeTrue()
            ->and((new NinoDetector)->isValid('AB123456C'))->toBeTrue();
    });
});

describe('GB_UTR', function (): void {
    it('needs a context word', function (): void {
        $utr = Fake::utr();

        expect(found("ref {$utr}"))->toBe([])
            ->and(found("UTR: {$utr}")['GB_UTR'] ?? [])->toBe([$utr])
            ->and(detect(new UtrDetector, "UTR {$utr}")[0]->confidence)->toBe(1.0);
    });

    it('accepts a space in the middle and a trailing K', function (): void {
        $utr = Fake::utr();
        $spaced = substr($utr, 0, 5).' '.substr($utr, 5);

        expect(found("Self Assessment UTR {$spaced}")['GB_UTR'] ?? [])->toBe([$spaced])
            ->and(found("UTR {$utr}K")['GB_UTR'] ?? [])->toBe(["{$utr}K"]);
    });

    it('checks the first digit', function (): void {
        $utr = Fake::utr();
        $wrong = (string) (((int) $utr[0] + 1) % 10).substr($utr, 1);

        expect((new UtrDetector)->isValid('1955839661'))->toBeTrue()
            ->and((new UtrDetector)->isValid($wrong))->toBeFalse()
            ->and((new UtrDetector)->isValid('195583966'))->toBeFalse()
            ->and(found("UTR {$wrong}"))->toBe([]);
    });
});

describe('GB_SORT_CODE', function (): void {
    it('needs a context word', function (): void {
        $code = Fake::sortCode();

        expect(found("date {$code}"))->toBe([])
            ->and(found("Sort code: {$code}")['GB_SORT_CODE'] ?? [])->toBe([$code])
            ->and(found('sort code 12 34 56')['GB_SORT_CODE'] ?? [])->toBe(['12 34 56'])
            ->and(found('sort code 123456')['GB_SORT_CODE'] ?? [])->toBe(['123456']);
    });

    it('rejects mixed separators, wrong lengths and zeros', function (): void {
        expect((new SortCodeDetector)->isValid('12-34-56'))->toBeTrue()
            ->and((new SortCodeDetector)->isValid('12-34 56'))->toBeFalse()
            ->and((new SortCodeDetector)->isValid('12-34-5'))->toBeFalse()
            ->and((new SortCodeDetector)->isValid('00-00-00'))->toBeFalse();
    });
});

it('masks a mixed British message', function (): void {
    $nino = Fake::nino();
    $utr = Fake::utr();

    $result = Veil::mask("NI {$nino}, UTR {$utr}, sort code 12-34-56, mail a@b.com", vault: 'gb');

    expect($result->text)->toBe('NI <GB_NINO_1>, UTR <GB_UTR_1>, sort code <GB_SORT_CODE_1>, mail <EMAIL_1>');
});
