<?php

declare(strict_types=1);

use Ladumor\Veil\Facades\Veil;
use Ladumor\Veil\Packs\BR\BrazilPack;
use Ladumor\Veil\Packs\BR\CnpjDetector;
use Ladumor\Veil\Packs\BR\CpfDetector;
use Ladumor\Veil\Packs\BR\PhoneDetector;
use Ladumor\Veil\Packs\BR\PixDetector;
use Ladumor\Veil\Tests\Support\Fake;

beforeEach(fn () => $this->veil(['countries' => ['BR']]));

it('exposes its code and detectors', function (): void {
    expect((new BrazilPack)->code())->toBe('BR')
        ->and(array_map(fn ($d) => $d->type(), (new BrazilPack)->detectors()))->toBe(['BR_CPF', 'BR_CNPJ', 'BR_PIX', 'BR_PHONE']);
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

describe('BR_PHONE', function (): void {
    it('finds mobiles and landlines in the usual formats', function (string $number): void {
        expect(found("Me liga no {$number} amanhã")['BR_PHONE'] ?? [])->toBe([$number]);
    })->with(['+55 11 91234-5678', '+5511912345678', '0055 11 91234 5678', '(11) 91234-5678', '(011) 91234-5678', '11 91234-5678', '(21) 3456-7890', '21 3456 7890']);

    it('needs a context word for a bare run of digits', function (): void {
        expect(detect(new PhoneDetector, 'x 11912345678')[0]->confidence)->toBe(0.5)
            ->and(found('pedido 11912345678'))->toBe([])
            ->and(found('celular 11912345678')['BR_PHONE'] ?? [])->toBe(['11912345678']);
    });

    it('rejects area codes with 0, mobiles without the 9 and wrong lengths', function (string $number): void {
        expect((new PhoneDetector)->isValid($number))->toBeFalse();
    })->with(['(10) 91234-5678', '(11) 81234-5678', '(11) 61234-567', '(11) 91234-567', '(11) 912345-6789']);
});

it('masks a mixed Brazilian message', function (): void {
    $cpf = Fake::cpf();
    $cnpj = Fake::cnpj();
    $key = Fake::pixKey();

    $result = Veil::mask("CPF {$cpf}, CNPJ {$cnpj}, chave pix {$key}, mail a@b.com", vault: 'br');

    expect($result->text)->toBe('CPF <BR_CPF_1>, CNPJ <BR_CNPJ_1>, chave pix <BR_PIX_1>, mail <EMAIL_1>');
});
