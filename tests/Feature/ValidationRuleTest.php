<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use Ladumor\Veil\Checksums\Iso7064Mod11_10;
use Ladumor\Veil\Checksums\LuhnMod36;
use Ladumor\Veil\Checksums\Mod97;
use Ladumor\Veil\Checksums\Verhoeff;
use Ladumor\Veil\Detectors\Global\EmailDetector;
use Ladumor\Veil\Facades\Veil;
use Ladumor\Veil\Rules\VeilRule;
use Ladumor\Veil\Tests\Support\Fake;

function generated(string $payload, string $check): string
{
    return $payload.$check;
}

it('validates with the string rule', function (string $rule, string $valid, string $invalid): void {
    expect(Validator::make(['v' => $valid], ['v' => "veil:{$rule}"])->passes())->toBeTrue()
        ->and(Validator::make(['v' => $invalid], ['v' => "veil:{$rule}"])->passes())->toBeFalse();
})->with([
    'pan' => ['in.pan', 'ABCPE1234F', 'ABCDE1234F'],
    'passport' => ['in.passport', 'A1234567', 'A123456'],
    'driving licence' => ['in.driving_licence', 'MH14 20110012345', 'XX14 20110012345'],
    'nino' => ['gb.nino', 'AB 12 34 56 C', 'QQ 12 34 56 C'],
    'utr' => ['gb.utr', '1955839661', '2955839661'],
    'sort code' => ['gb.sort_code', '12-34-56', '12-34-5'],
    'cpf' => ['br.cpf', '123.456.789-09', '123.456.789-00'],
    'cnpj' => ['br.cnpj', '11.222.333/0001-81', '11.222.333/0001-80'],
    'cnpj alphanumeric' => ['br.cnpj', '12.ABC.345/01DE-35', '12.ABC.345/01DE-36'],
    'pix' => ['br.pix', '123e4567-e89b-42d3-a456-426614174000', '123e4567'],
    'nik' => ['id.nik', '3201014101900001', '3201013201900001'],
    'npwp' => ['id.npwp', '01.234.567.4-901.000', '01.234.567.5-901.000'],
    'gb phone' => ['gb.phone', '+44 7700 900123', '+44 0800 123 4567'],
    'br phone' => ['br.phone', '(11) 91234-5678', '(11) 81234-5678'],
    'id phone' => ['id.phone', '0812 3456 7890', '021 1234 5678'],
    'nir' => ['fr.nir', '2 95 10 99 126 111 93', '2 95 10 99 126 111 94'],
    'siren' => ['fr.siren', '732 829 320', '732 829 321'],
    'siret' => ['fr.siret', '732 829 320 00074', '732 829 320 00075'],
    'bsn' => ['nl.bsn', '123456782', '123456781'],
    'kvk' => ['nl.kvk', '12345678', '1234567'],
    'tckn' => ['tr.tckn', '10000000146', '10000000147'],
    'vkn' => ['tr.vkn', '4540536920', '4540536921'],
    'tfn' => ['au.tfn', '123 456 782', '123 456 781'],
    'abn' => ['au.abn', '51 824 753 556', '51 824 753 557'],
    'medicare' => ['au.medicare', '2123 45670 1', '2123 45671 1'],
    'fr phone' => ['fr.phone', '06 12 34 56 78', '08 00 12 34 56'],
    'nl phone' => ['nl.phone', '06-12345678', '0800-1234567'],
    'tr phone' => ['tr.phone', '0532 123 45 67', '0632 123 45 67'],
    'au phone' => ['au.phone', '0412 345 678', '05 9876 5432'],
    'dni' => ['es.dni', '12345678Z', '12345678A'],
    'nie' => ['es.nie', 'X1234567L', 'X1234567M'],
    'cif' => ['es.cif', 'B12345674', 'B12345675'],
    'es phone' => ['es.phone', '+34 612 345 678', '+34 900 123 456'],
    'codice fiscale' => ['it.codice-fiscale', 'RSSMRA85T10A562S', 'RSSMRA85T10A562T'],
    'partita iva' => ['it.partita-iva', '00743110157', '00743110158'],
    'it phone' => ['it.phone', '+39 312 345 6789', '+39 512 345 6789'],
    'sin' => ['ca.sin', '130 692 544', '130 692 545'],
    'bn' => ['ca.bn', '123456782 RT0001', '123456783 RT0001'],
    'ca phone' => ['ca.phone', '(416) 555-0123', '(212) 555-0123'],
    'curp' => ['mx.curp', 'BOXW310820HNERXN09', 'BOXW310820HNERXN08'],
    'rfc' => ['mx.rfc', 'GODE561231GR8', 'GODE561331GR8'],
    'mx phone' => ['mx.phone', '+52 55 1234 5678', '+52 55 1234 567'],
    'aadhaar' => fn () => ['in.aadhaar', $v = generated('23456789012', Verhoeff::checkDigit('23456789012')), Fake::breakCheck($v)],
    'gstin' => fn () => ['in.gstin', $v = generated('27ABCPE1234F1Z', LuhnMod36::checkCharacter('27ABCPE1234F1Z')), Fake::breakCheck($v)],
    'de vat' => fn () => ['de.vat', $v = 'DE'.generated('12345678', Iso7064Mod11_10::checkDigit('12345678')), Fake::breakCheck($v)],
    'de tax id' => fn () => ['de.tax_id', $v = generated('1234567891', Iso7064Mod11_10::checkDigit('1234567891')), Fake::breakCheck($v)],
    'ssn' => ['us.ssn', '123-45-6789', '666-45-6789'],
    'iban' => fn () => ['iban', $v = 'DE'.Mod97::checkDigits('123456781234567890DE').'123456781234567890', Fake::breakCheck($v)],
    'email' => ['email', 'a@b.com', 'a@b'],
    'type name' => ['IN_PAN', 'ABCPE1234F', 'ABCPE0000F'],
]);

it('only needs the format, not context words', function (): void {
    expect(Validator::make(['ein' => Fake::ein(), 'epic' => Fake::epic()], ['ein' => 'veil:us.ein', 'epic' => 'veil:in.voter_id'])->passes())->toBeTrue();
});

it('works with packs that are not enabled', function (): void {
    $this->veil(['countries' => []]);

    expect(Validator::make(['v' => 'ABCPE1234F'], ['v' => 'veil:in.pan'])->passes())->toBeTrue();
});

it('has a translated message with the type label', function (): void {
    $validator = Validator::make(['pan' => 'nope', 'dl' => 'nope', 'x' => 'nope'], ['pan' => 'veil:in.pan', 'dl' => 'veil:in.driving_licence', 'x' => 'veil:xx.unknown']);

    expect($validator->errors()->first('pan'))->toBe('The pan field must be a valid PAN.')
        ->and($validator->errors()->first('dl'))->toBe('The dl field must be a valid driving licence number.')
        ->and($validator->errors()->first('x'))->toBe('The x field must be a valid XX_UNKNOWN.');

    app()->setLocale('de');

    expect(Validator::make(['vat' => 'x'], ['vat' => 'veil:de.vat'])->errors()->first('vat'))
        ->toBe('Das Feld vat muss eine gültige Umsatzsteuer-Identifikationsnummer sein.');
});

it('works as a rule object', function (): void {
    $validator = Validator::make(['pan' => 'nope', 'ok' => 'ABCPE1234F', 'n' => 12, 'a' => ['x']], [
        'pan' => [new VeilRule('in.pan')],
        'ok' => [new VeilRule('IN_PAN')],
        'n' => [new VeilRule('in.pan')],
        'a' => [new VeilRule('in.pan')],
    ]);

    expect($validator->errors()->keys())->toBe(['pan', 'n', 'a'])
        ->and($validator->errors()->first('pan'))->toBe('The pan field must be a valid PAN.')
        ->and((new VeilRule('de.tax-id'))->type)->toBe('DE_TAX_ID');
});

it('exposes isValid() on the manager', function (): void {
    expect(Veil::isValid('in.pan', 'ABCPE1234F'))->toBeFalse()
        ->and(Veil::isValid('IN_PAN', 'ABCPE1234F'))->toBeTrue()
        ->and(Veil::isValid('NOPE', 'x'))->toBeFalse()
        ->and(Veil::detector('email'))->toBeInstanceOf(EmailDetector::class);
});
