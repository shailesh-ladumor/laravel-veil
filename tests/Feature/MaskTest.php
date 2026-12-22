<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Ladumor\Veil\Contracts\CountryPack;
use Ladumor\Veil\Contracts\Vault;
use Ladumor\Veil\Detection\RegexDetector;
use Ladumor\Veil\Exceptions\VeilException;
use Ladumor\Veil\Facades\Veil;
use Ladumor\Veil\Tests\Support\Fake;
use Ladumor\Veil\Vault\ArrayVault;
use Ladumor\Veil\Vault\CacheVault;

it('masks and restores the example from the README', function (): void {
    $result = Veil::mask('My PAN is ABCPE1234F and email is a@b.com', vault: 'chat:42');

    expect($result->text)->toBe('My PAN is <IN_PAN_1> and email is <EMAIL_1>')
        ->and($result->vaultId)->toBe('chat:42')
        ->and($result->types())->toBe(['IN_PAN', 'EMAIL'])
        ->and($result->hasFindings())->toBeTrue()
        ->and((string) $result)->toBe($result->text)
        ->and(Veil::unmask('I noted <IN_PAN_1>.', vault: 'chat:42'))->toBe('I noted ABCPE1234F.');
});

it('gives the same value the same placeholder within a vault, across calls', function (): void {
    $first = Veil::mask('PAN ABCPE1234F, again ABCPE1234F, other XYZPK9876Q', vault: 'v');
    $second = Veil::mask('Still ABCPE1234F, and new LMNPT5555R', vault: 'v');

    expect($first->text)->toBe('PAN <IN_PAN_1>, again <IN_PAN_1>, other <IN_PAN_2>')
        ->and($second->text)->toBe('Still <IN_PAN_1>, and new <IN_PAN_3>');
});

it('isolates vaults', function (): void {
    Veil::mask('a@b.com', vault: 'one');
    Veil::mask('c@d.com', vault: 'two');

    expect(Veil::unmask('<EMAIL_1>', vault: 'one'))->toBe('a@b.com')
        ->and(Veil::unmask('<EMAIL_1>', vault: 'two'))->toBe('c@d.com')
        ->and(Veil::unmask('<EMAIL_1>', vault: 'three'))->toBe('<EMAIL_1>');
});

it('generates a vault id when none is given', function (): void {
    $result = Veil::mask('a@b.com');

    expect($result->vaultId)->toStartWith('veil:')
        ->and(Veil::unmask($result->text, $result->vaultId))->toBe('a@b.com');
});

it('tolerates placeholders the model reformatted, and leaves unknown ones alone', function (string $reply): void {
    Veil::mask('PAN ABCPE1234F', vault: 't');

    expect(Veil::unmask("Saved {$reply}.", vault: 't'))->toBe('Saved ABCPE1234F.');
})->with(['<IN_PAN_1>', '<in_pan_1>', '< IN_PAN_1 >', '<IN PAN 1>', '<IN-PAN-1>', '&lt;IN_PAN_1&gt;', '\u003cIN_PAN_1\u003e']);

it('leaves unknown placeholders and look-alikes untouched', function (): void {
    Veil::mask('PAN ABCPE1234F', vault: 'u');

    expect(Veil::unmask('<IN_PAN_2> <EMAIL_1> <IN_PAN_1x> a < b > c', vault: 'u'))->toBe('<IN_PAN_2> <EMAIL_1> <IN_PAN_1x> a < b > c')
        ->and(Veil::unmask('', vault: 'u'))->toBe('');
});

it('round-trips many generated mixed inputs', function (): void {
    $generators = [
        fn () => Fake::pan(), fn () => Fake::aadhaar(), fn () => Fake::gstin(), fn () => Fake::card(),
        fn () => Fake::iban(['DE', 'GB', 'FR'][mt_rand(0, 2)]), fn () => Fake::ssn(), fn () => Fake::deVat(),
        fn () => Fake::deTaxId(), fn () => 'user'.mt_rand(1, 999).'@example.com', fn () => '+91 '.Fake::inMobile(),
    ];
    $fillers = ['Hello', 'please check', 'and', 'my number is', 'thanks!', 'Rechnung', 'मेरा', '—', 'id:', ','];

    for ($i = 0; $i < 200; $i++) {
        $parts = [];

        for ($j = 0, $n = mt_rand(1, 6); $j < $n; $j++) {
            $parts[] = $fillers[array_rand($fillers)];
            $parts[] = $generators[array_rand($generators)]();
        }

        $text = implode(' ', $parts);
        $masked = Veil::mask($text, vault: "rt:{$i}");

        expect(Veil::unmask($masked->text, vault: "rt:{$i}"))->toBe($text);

        foreach ($masked->findings as $finding) {
            expect($masked->text)->not->toContain($finding->value);
        }
    }
});

it('redacts without a vault', function (): void {
    $result = Veil::mask('PAN ABCPE1234F, a@b.com', mode: 'redact');

    expect($result->text)->toBe('PAN [IN_PAN], [EMAIL]')
        ->and($result->vaultId)->toBeNull()
        ->and($result->replacements)->toBe(['a@b.com' => '[EMAIL]', 'ABCPE1234F' => '[IN_PAN]']);
});

it('masks partially, keeping separators and the last characters', function (): void {
    $aadhaar = Fake::aadhaar();
    $spaced = trim(chunk_split($aadhaar, 4, ' '));
    $result = Veil::mask("Aadhaar {$spaced}", mode: 'mask');

    expect($result->text)->toBe('Aadhaar XXXX XXXX '.substr($aadhaar, -4))
        ->and(app(Ladumor\Veil\Veil::class)->scan($result->text))->toBe([]);
});

it('uses the configured mode, token format and mask settings', function (): void {
    $veil = $this->veil(['mode' => 'redact', 'redact_format' => '{{%s}}']);
    expect($veil->mask('a@b.com')->text)->toBe('{{EMAIL}}');

    $veil = $this->veil(['mode' => 'tokenize', 'token_format' => '[[%s#%d]]']);
    $masked = $veil->mask('a@b.com', vault: 'f');
    expect($masked->text)->toBe('[[EMAIL#1]]')
        ->and($veil->unmask('got [[ email # 1 ]]', 'f'))->toBe('got a@b.com');

    $veil = $this->veil(['mode' => 'mask', 'mask_char' => '*', 'mask_visible' => 2]);
    expect($veil->mask('PAN ABCPE1234F')->text)->toBe('PAN ********4F');
});

it('rejects unknown modes and broken token formats', function (): void {
    expect(fn () => Veil::mask('x', mode: 'shred'))->toThrow(VeilException::class)
        ->and(fn () => $this->veil(['token_format' => '<%d_%s>']))->toThrow(VeilException::class)
        ->and(fn () => $this->veil(['token_format' => '<TOKEN>']))->toThrow(VeilException::class);
});

it('returns the text unchanged when nothing is found', function (): void {
    $result = Veil::mask('Nothing to see here.', vault: 'n');

    expect($result->text)->toBe('Nothing to see here.')
        ->and($result->findings)->toBe([])
        ->and(app(Vault::class)->all('n'))->toBe([]);
});

it('forgets a vault', function (): void {
    Veil::mask('a@b.com', vault: 'gone');
    Veil::forget('gone');

    expect(Veil::unmask('<EMAIL_1>', vault: 'gone'))->toBe('<EMAIL_1>');
});

it('registers a country pack at runtime with extend()', function (): void {
    $pack = new class implements CountryPack
    {
        public function code(): string
        {
            return 'XX';
        }

        public function detectors(): array
        {
            return [new class extends RegexDetector
            {
                public function type(): string
                {
                    return 'XX_MEMBER';
                }

                protected function pattern(): string
                {
                    return '/\bMBR-\d{6}\b/u';
                }

                protected function validate(string $normalized): bool
                {
                    return true;
                }
            }];
        }
    };

    $this->veil(['countries' => []]);
    Veil::extend('xx', $pack);

    expect(Veil::countries())->toBe(['XX'])
        ->and(Veil::mask('member MBR-123456', vault: 'x')->text)->toBe('member <XX_MEMBER_1>')
        ->and(Veil::pack('XX'))->toBe($pack)
        ->and(Veil::detector('XX_MEMBER')?->type())->toBe('XX_MEMBER');
});

it('rejects pack classes that are not packs', function (): void {
    $this->veil(['countries' => ['ZZ'], 'packs' => ['ZZ' => stdClass::class]])->scan('x');
})->throws(VeilException::class);

describe('vault drivers', function (): void {
    it('binds the configured driver', function (): void {
        expect($this->veil(['vault.driver' => 'array'])->vault())->toBeInstanceOf(ArrayVault::class)
            ->and($this->veil(['vault.driver' => 'cache'])->vault())->toBeInstanceOf(CacheVault::class);
    });

    it('fails on unknown drivers', function (): void {
        $this->veil(['vault.driver' => 'redis-cluster-of-dreams']);
    })->throws(VeilException::class);

    it('stores the map encrypted in the cache, and expires it with the TTL', function (): void {
        $veil = $this->veil(['vault.driver' => 'cache', 'vault.store' => 'array', 'vault.ttl' => 60]);
        $veil->mask('PAN ABCPE1234F', vault: 'chat:7');

        $raw = Cache::store('array')->get('veil:'.hash('sha256', 'chat:7'));

        expect($raw)->toBeString()->not->toContain('ABCPE1234F')
            ->and($veil->unmask('<IN_PAN_1>', 'chat:7'))->toBe('ABCPE1234F');

        $this->travel(61)->seconds();

        expect($veil->unmask('<IN_PAN_1>', 'chat:7'))->toBe('<IN_PAN_1>');
    });

    it('can store the map unencrypted and survives corrupt entries', function (): void {
        $veil = $this->veil(['vault.driver' => 'cache', 'vault.store' => 'array', 'vault.encrypt' => false]);
        $veil->mask('a@b.com', vault: 'plain');

        $key = 'veil:'.hash('sha256', 'plain');
        expect(Cache::store('array')->get($key))->toBe('{"<EMAIL_1>":"a@b.com"}');

        Cache::store('array')->put($key, 'not json');
        expect($veil->vault()->all('plain'))->toBe([]);

        Cache::store('array')->put($key, '[1, "x"]');
        expect($veil->vault()->all('plain'))->toBe(['1' => 'x']);
    });

    it('implements get() on both drivers', function (): void {
        $array = new ArrayVault;
        $array->put('v', '<A_1>', 'one');

        $cache = new CacheVault(Cache::store('array'));
        $cache->put('v', '<A_1>', 'one');

        expect($array->get('v', '<A_1>'))->toBe('one')->and($array->get('v', '<A_2>'))->toBeNull()
            ->and($cache->get('v', '<A_1>'))->toBe('one')->and($cache->get('v', '<A_2>'))->toBeNull();
    });
});
