<?php

declare(strict_types=1);

use Ladumor\Veil\Facades\Veil;
use Ladumor\Veil\Packs\NL\BsnDetector;
use Ladumor\Veil\Packs\NL\KvkDetector;
use Ladumor\Veil\Packs\NL\NetherlandsPack;
use Ladumor\Veil\Tests\Support\Fake;

beforeEach(fn () => $this->veil(['countries' => ['NL']]));

it('exposes its code and detectors', function (): void {
    expect((new NetherlandsPack)->code())->toBe('NL')
        ->and(array_map(fn ($d) => $d->type(), (new NetherlandsPack)->detectors()))->toBe(['NL_BSN', 'NL_KVK']);
});

describe('NL_BSN', function (): void {
    it('needs a context word and accepts the usual formats', function (): void {
        $bsn = Fake::bsn();
        $dotted = substr($bsn, 0, 4).'.'.substr($bsn, 4, 2).'.'.substr($bsn, 6);
        $spaced = implode(' ', str_split($bsn, 3));

        expect(found("ref {$bsn}"))->toBe([])
            ->and(found("BSN: {$bsn}")['NL_BSN'] ?? [])->toBe([$bsn])
            ->and(found("burgerservicenummer {$dotted}")['NL_BSN'] ?? [])->toBe([$dotted])
            ->and(found("bsn {$spaced}")['NL_BSN'] ?? [])->toBe([$spaced])
            ->and(detect(new BsnDetector, "BSN {$bsn}")[0]->confidence)->toBe(1.0);
    });

    it('checks the 11-proof', function (): void {
        expect((new BsnDetector)->isValid('123456782'))->toBeTrue()
            ->and((new BsnDetector)->isValid('111222333'))->toBeTrue()
            ->and((new BsnDetector)->isValid('123456781'))->toBeFalse()
            ->and((new BsnDetector)->isValid('000000000'))->toBeFalse()
            ->and((new BsnDetector)->isValid('12345678'))->toBeFalse();
    });
});

describe('NL_KVK', function (): void {
    it('needs a context word', function (): void {
        expect(found('order 12345678'))->toBe([])
            ->and(found('KvK-nummer 12345678')['NL_KVK'] ?? [])->toBe(['12345678'])
            ->and((new KvkDetector)->isValid('00000000'))->toBeFalse()
            ->and((new KvkDetector)->isValid('1234567'))->toBeFalse();
    });
});

it('masks a mixed Dutch message', function (): void {
    $result = Veil::mask('BSN 123456782, KvK 12345678, mail a@b.com', vault: 'nl');

    expect($result->text)->toBe('BSN <NL_BSN_1>, KvK <NL_KVK_1>, mail <EMAIL_1>');
});
