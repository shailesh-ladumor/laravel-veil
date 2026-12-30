<?php

declare(strict_types=1);

/*
 * Every value and output shown in README.md and docs/ is checked here,
 * so the documentation cannot drift from the code.
 */

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Ladumor\Veil\Facades\Veil;
use Ladumor\Veil\Logging\MaskPersonalDataProcessor;
use Monolog\Level;
use Monolog\LogRecord;

it('identifier examples', function (string $text, string $type, ?float $conf) {
    $f = app(Ladumor\Veil\Veil::class)->scan($text);
    expect($f)->toHaveCount(1)->and($f[0]->type)->toBe($type);
    if ($conf !== null) {
        expect($f[0]->confidence)->toBe($conf);
    }
})->with([
    ['x jane.doe@example.com', 'EMAIL', 0.95],
    ['x 4111 1111 1111 1111', 'CREDIT_CARD', 0.95],
    ['x DE28 6910 3889 0340 7816 97', 'IBAN', 0.95],
    ['x 3486 1770 0978', 'IN_AADHAAR', 0.95],
    ['x ABCPE1234F', 'IN_PAN', 0.7],
    ['x 27ABCPE1234F6Z6', 'IN_GSTIN', 0.95],
    ['x ravi.k@okhdfcbank', 'IN_UPI', 0.9],
    ['x ABCD0123456', 'IN_IFSC', 0.6],
    ['x +91 90000 00000', 'IN_MOBILE', 0.7],
    ['voter id GNX4428736', 'IN_VOTER_ID', 1.0],
    ['passport A1234567', 'IN_PASSPORT', 0.85],
    ['x MH14 20110012345', 'IN_DRIVING_LICENCE', 0.7],
    ['DL no MH-14-2011-0012345', 'IN_DRIVING_LICENCE', 0.85],
    ['x 123-45-6789', 'US_SSN', 0.7],
    ['x 919-59-2169', 'US_ITIN', 0.7],
    ['EIN 06-8978843', 'US_EIN', 0.85],
    ['x (415) 555-0132', 'US_PHONE', 0.7],
    ['x 88735496204', 'DE_TAX_ID', 0.95],
    ['x DE741815917', 'DE_VAT', 0.95],
    ['x DE 741 815 917', 'DE_VAT', 0.95],
    ['x +49 151 23456789', 'DE_PHONE', 0.7],
    ['x +49 (0)30 1234567', 'DE_PHONE', 0.7],
    ['Tel 030/1234567', 'DE_PHONE', 0.85],
    ['x 987 654 3210 mobile', 'IN_MOBILE', 0.85],
]);

it('identifier examples for GB, BR and ID', function (string $text, string $type, float $conf) {
    $f = $this->veil(['countries' => ['GB', 'BR', 'ID']])->scan($text);
    expect($f)->toHaveCount(1)->and($f[0]->type)->toBe($type)->and($f[0]->confidence)->toBe($conf);
})->with([
    ['x AB 12 34 56 C', 'GB_NINO', 0.7],
    ['UTR 1955839661', 'GB_UTR', 1.0],
    ['sort code 12-34-56', 'GB_SORT_CODE', 0.85],
    ['x 123.456.789-09', 'BR_CPF', 0.95],
    ['x 11.222.333/0001-81', 'BR_CNPJ', 0.95],
    ['x 12.ABC.345/01DE-35', 'BR_CNPJ', 0.95],
    ['pix 123e4567-e89b-42d3-a456-426614174000', 'BR_PIX', 0.85],
    ['NIK 3201014101900001', 'ID_NIK', 0.85],
    ['x 01.234.567.4-901.000', 'ID_NPWP', 0.95],
    ['x +44 7700 900123', 'GB_PHONE', 0.7],
    ['x +55 11 91234-5678', 'BR_PHONE', 0.7],
    ['x +62 812-3456-7890', 'ID_PHONE', 0.7],
]);

it('identifier examples for FR, NL, TR and AU', function (string $text, string $type, float $conf) {
    $f = $this->veil(['countries' => ['FR', 'NL', 'TR', 'AU']])->scan($text);
    expect($f)->toHaveCount(1)->and($f[0]->type)->toBe($type)->and($f[0]->confidence)->toBe($conf);
})->with([
    ['x 2 95 10 99 126 111 93', 'FR_NIR', 0.95],
    ['SIREN 732 829 320', 'FR_SIREN', 1.0],
    ['SIRET 732 829 320 00074', 'FR_SIRET', 1.0],
    ['BSN 1234.56.782', 'NL_BSN', 1.0],
    ['KvK 12345678', 'NL_KVK', 0.85],
    ['x 10000000146', 'TR_TCKN', 0.95],
    ['VKN 4540536920', 'TR_VKN', 1.0],
    ['TFN 123 456 782', 'AU_TFN', 1.0],
    ['x 51 824 753 556', 'AU_ABN', 0.95],
    ['Medicare 2123 45670 1', 'AU_MEDICARE', 1.0],
    ['x +33 6 12 34 56 78', 'FR_PHONE', 0.7],
    ['x +31 6 12345678', 'NL_PHONE', 0.7],
    ['x +90 532 123 45 67', 'TR_PHONE', 0.7],
    ['x +61 412 345 678', 'AU_PHONE', 0.7],
]);

it('identifier examples for ES, IT, CA and MX', function (string $text, string $type, float $conf) {
    $f = $this->veil(['countries' => ['ES', 'IT', 'CA', 'MX']])->scan($text);
    expect($f)->toHaveCount(1)->and($f[0]->type)->toBe($type)->and($f[0]->confidence)->toBe($conf);
})->with([
    ['x 12345678Z', 'ES_DNI', 0.95],
    ['x X1234567L', 'ES_NIE', 0.95],
    ['CIF B12345674', 'ES_CIF', 1.0],
    ['x +34 612 345 678', 'ES_PHONE', 0.7],
    ['x RSSMRA85T10A562S', 'IT_CODICE_FISCALE', 0.95],
    ['x IT00743110157', 'IT_PARTITA_IVA', 0.95],
    ['x +39 312 345 6789', 'IT_PHONE', 0.7],
    ['SIN 130 692 544', 'CA_SIN', 1.0],
    ['x 123456782 RT0001', 'CA_BN', 0.95],
    ['x (416) 555-0123', 'CA_PHONE', 0.7],
    ['x BOXW310820HNERXN09', 'MX_CURP', 0.95],
    ['x GODE561231GR8', 'MX_RFC', 0.95],
    ['x +52 55 1234 5678', 'MX_PHONE', 0.7],
]);

it('keeps every pack apart when all are enabled', function (string $text, string $type) {
    $f = $this->veil(['countries' => array_keys(Ladumor\Veil\Veil::BUILT_IN_PACKS)])->scan($text);
    expect(array_map(fn ($x) => $x->type, $f))->toBe([$type]);
})->with([
    ['x 3486 1770 0978', 'IN_AADHAAR'],
    ['x 88735496204', 'DE_TAX_ID'],
    ['x 123.456.789-09', 'BR_CPF'],
    ['x 10000000146', 'TR_TCKN'],
    ['x 295109912611193', 'FR_NIR'],
    ['x 51 824 753 556', 'AU_ABN'],
    ['x +44 7700 900123', 'GB_PHONE'],
    ['x +55 11 91234-5678', 'BR_PHONE'],
    ['x +62 812-3456-7890', 'ID_PHONE'],
    ['x 4111 1111 1111 1111', 'CREDIT_CARD'],
    ['x 12345678Z', 'ES_DNI'],
    ['x X1234567L', 'ES_NIE'],
    ['x RSSMRA85T10A562S', 'IT_CODICE_FISCALE'],
    ['x IT00743110157', 'IT_PARTITA_IVA'],
    ['x BOXW310820HNERXN09', 'MX_CURP'],
    ['x GODE561231GR8', 'MX_RFC'],
    ['x 123456782 RT0001', 'CA_BN'],
    ['x +33 6 12 34 56 78', 'FR_PHONE'],
    ['x +31 6 12345678', 'NL_PHONE'],
    ['x +90 532 123 45 67', 'TR_PHONE'],
    ['x +61 412 345 678', 'AU_PHONE'],
    ['x +34 612 345 678', 'ES_PHONE'],
    ['x +39 312 345 6789', 'IT_PHONE'],
    ['x +52 55 1234 5678', 'MX_PHONE'],
    ['x (416) 555-0123', 'US_PHONE'],
]);

it('usage examples', function () {
    expect(Veil::mask('PAN ABCPE1234F', vault: 'chat:42')->text)->toBe('PAN <IN_PAN_1>')
        ->and(Veil::mask('Again ABCPE1234F, and XYZPK9876Q', vault: 'chat:42')->text)->toBe('Again <IN_PAN_1>, and <IN_PAN_2>')
        ->and(Veil::unmask('<IN_PAN_1>', vault: 'chat:99'))->toBe('<IN_PAN_1>');
    $t = 'PAN ABCPE1234F, card 4111 1111 1111 1111';
    expect(Veil::mask($t, vault: 'm')->text)->toBe('PAN <IN_PAN_1>, card <CREDIT_CARD_1>')
        ->and(Veil::mask($t, mode: 'redact')->text)->toBe('PAN [IN_PAN], card [CREDIT_CARD]')
        ->and(Veil::mask($t, mode: 'mask')->text)->toBe('PAN XXXXXX234F, card XXXX XXXX XXXX 1111');
    $f = Veil::scan('Call me on (415) 555-0132 or mail a@b.com');
    expect(array_map(fn ($x) => [$x->type, $x->value], $f))->toBe([['US_PHONE', '(415) 555-0132'], ['EMAIL', 'a@b.com']]);
    expect(Veil::mask('My card 4111 1111 1111 1111 was charged twice', mode: 'redact')->text)->toBe('My card [CREDIT_CARD] was charged twice');
    expect(Veil::isValid('IN_PAN', 'ABCDE1234F'))->toBeFalse();
});

it('troubleshooting examples', function () {
    expect(Veil::scan('Order 9876543210 shipped'))->toBe([]);
    $v = $this->veil(['min_confidence' => 0.4]);
    expect(array_map(fn ($x) => $x->toArray(), $v->scan('Order 9876543210 shipped')))
        ->toBe([['type' => 'IN_MOBILE', 'value' => '9876543210', 'start' => 6, 'end' => 16, 'confidence' => 0.5]]);
    $v = $this->veil(['min_confidence' => 0.6]);
    expect($v->scan('PAN abcpe1234f'))->toBe([])->and($v->scan('Aadhaar 3486-1770 0978'))->toBe([]);
});

it('validation examples', function () {
    expect(Validator::make(
        ['aadhaar' => '3486 1770 0978', 'vat' => 'DE 741 815 917', 'card' => '4111-1111-1111-1111', 'tax' => '88735496204', 'ifsc' => 'ABCD0123456', 'ein' => '06-8978843'],
        ['aadhaar' => 'veil:in.aadhaar', 'vat' => 'veil:de.vat', 'card' => 'veil:credit_card', 'tax' => 'veil:de.tax-id', 'ifsc' => 'veil:in.ifsc', 'ein' => 'veil:us.ein'],
    )->errors()->all())->toBe([]);
    expect(Validator::make(['pan' => 'x'], ['pan' => 'veil:in.pan'], ['pan.veil' => 'Please check your PAN.'])->errors()->first('pan'))->toBe('Please check your PAN.');
    expect(array_keys(ServiceProvider::$publishGroups))->toContain('veil-translations');
});

it('logging examples', function () {
    $r = new LogRecord(new DateTimeImmutable, 't', Level::Info, 'Signup from a@b.com', ['pan' => 'ABCPE1234F', 'plan' => 'pro']);
    $out = (new MaskPersonalDataProcessor)($r);
    expect($out->message)->toBe('Signup from [EMAIL]')->and($out->context)->toBe(['pan' => '[IN_PAN]', 'plan' => 'pro']);
    $out = (new MaskPersonalDataProcessor('mask'))($r);
    expect($out->message)->toBe('Signup from X@b.com')->and($out->context['pan'])->toBe('XXXXXX234F');
});

it('masks the custom pattern, allow-list and secrets examples', function (): void {
    $this->veil(['patterns' => ['CUSTOMER_ID' => '/\bCUST-\d{6}\b/'], 'allow' => ['support@example.com']]);

    expect(Veil::mask('CUST-482913 wrote from support@example.com', vault: 'chat:42')->text)
        ->toBe('<CUSTOMER_ID_1> wrote from support@example.com')
        ->and(Veil::mask('DB_PASSWORD=S3cret!pass', mode: 'redact')->text)->toBe('DB_PASSWORD=[SECRET]')
        ->and(Veil::mask('mysql://app:pa55word@db/app', mode: 'redact')->text)->toBe('mysql://app:[SECRET]@db/app')
        ->and(Veil::mask('DB_PASSWORD=S3cret!pass', vault: 'chat:43')->text)->toBe('DB_PASSWORD=<SECRET_1>');
});
