<?php

declare(strict_types=1);

use Ladumor\Veil\Facades\Veil;
use Ladumor\Veil\Packs\BR\BrazilPack;
use Ladumor\Veil\Packs\BR\CnpjDetector;
use Ladumor\Veil\Packs\BR\CpfDetector;
use Ladumor\Veil\Packs\BR\PixDetector;
use Ladumor\Veil\Tests\Support\Fake;

beforeEach(fn () => $this->veil(['countries' => ['BR']]));

it('exposes its code and detectors', function (): void {
    expect((new BrazilPack)->code())->toBe('BR')
        ->and(array_map(fn ($d) => $d->type(), (new BrazilPack)->detectors()))->toBe(['BR_CPF', 'BR_CNPJ', 'BR_PIX']);
});

describe('BR_CPF', function (): void {
    it('finds formatted and bare numbers', function (string $template): void {
        $cpf = Fake::cpf();
        $value = sprintf($template, $cpf, preg_replace('/\D/', '', $cpf));

        expect(found("Meu CPF é {$value}, obrigado")['BR_CPF'] ?? [])->toBe([$value]);
    })->with(['formatted' => '%1$s', 'bare' => '%2$s']);

    it('scores 1.0 with a context word and 0.95 without', function (): void {
        $cpf = Fake::cpf();

        expect(detect(new CpfDetector, "CPF {$cpf}")[0]->confidence)->toBe(1.0)
            ->and(detect(new CpfDetector, "x {$cpf}")[0]->confidence)->toBe(0.95);
    });

    it('rejects bad check digits, repeated digits, mixed dots and wrong lengths', function (): void {
        $detector = new CpfDetector;
        $cpf = Fake::cpf();

        expect($detector->isValid('123.456.789-09'))->toBeTrue()
            ->and($detector->isValid(Fake::breakCheck($cpf)))->toBeFalse()
            ->and($detector->isValid('111.111.111-11'))->toBeFalse()
            ->and($detector->isValid('123.456789-09'))->toBeFalse()
            ->and($detector->isValid('123.456.789-0'))->toBeFalse();
    });
});

describe('BR_CNPJ', function (): void {
    it('finds numeric CNPJs and wins over the CPF-shaped part', function (): void {
        $cnpj = Fake::cnpj();

        expect(found("CNPJ {$cnpj} ativo"))->toBe(['BR_CNPJ' => [$cnpj]])
            ->and(found(preg_replace('/\D/', '', $cnpj))['BR_CNPJ'] ?? [])->toBe([preg_replace('/\D/', '', $cnpj)]);
    });

    it('accepts the alphanumeric CNPJ', function (): void {
        $cnpj = Fake::cnpj(alphanumeric: true);
        $bare = str_replace(['.', '/', '-'], '', $cnpj);

        expect((new CnpjDetector)->isValid('12.ABC.345/01DE-35'))->toBeTrue()
            ->and(found("empresa {$cnpj}")['BR_CNPJ'] ?? [])->toBe([$cnpj])
            ->and(found("code {$bare}"))->toBe([])
            ->and(found("CNPJ {$bare}")['BR_CNPJ'] ?? [])->toBe([$bare]);
    });

    it('rejects bad check digits, repeated characters and lowercase', function (): void {
        $detector = new CnpjDetector;

        expect($detector->isValid('11.222.333/0001-81'))->toBeTrue()
            ->and($detector->isValid('11.222.333/0001-82'))->toBeFalse()
            ->and($detector->isValid('00.000.000/0000-00'))->toBeFalse()
            ->and($detector->isValid('12.abc.345/01de-35'))->toBeFalse();
    });
});

describe('BR_PIX', function (): void {
    it('needs a context word', function (): void {
        $key = Fake::pixKey();

        expect(found("request id {$key}"))->toBe([])
            ->and(found("Chave Pix: {$key}")['BR_PIX'] ?? [])->toBe([$key])
            ->and(found('pix '.strtoupper($key))['BR_PIX'] ?? [])->toBe([strtoupper($key)]);
    });

    it('validates the UUID shape', function (): void {
        expect((new PixDetector)->isValid('123e4567-e89b-42d3-a456-426614174000'))->toBeTrue()
            ->and((new PixDetector)->isValid('123e4567e89b42d3a456426614174000'))->toBeFalse()
            ->and((new PixDetector)->isValid('00000000-0000-0000-0000-000000000000'))->toBeFalse();
    });
});

it('masks a mixed Brazilian message', function (): void {
    $cpf = Fake::cpf();
    $cnpj = Fake::cnpj();
    $key = Fake::pixKey();

    $result = Veil::mask("CPF {$cpf}, CNPJ {$cnpj}, chave pix {$key}, mail a@b.com", vault: 'br');

    expect($result->text)->toBe('CPF <BR_CPF_1>, CNPJ <BR_CNPJ_1>, chave pix <BR_PIX_1>, mail <EMAIL_1>');
});
