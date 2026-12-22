<?php

declare(strict_types=1);

use Ladumor\Veil\Detectors\Global\CreditCardDetector;
use Ladumor\Veil\Detectors\Global\EmailDetector;
use Ladumor\Veil\Detectors\Global\IbanDetector;
use Ladumor\Veil\Detectors\Global\IpAddressDetector;
use Ladumor\Veil\Tests\Support\Fake;

describe('EMAIL', function (): void {
    it('finds addresses in a sentence, at the edges and next to punctuation', function (string $text, string $email): void {
        expect(found($text)['EMAIL'] ?? [])->toBe([$email]);
    })->with([
        'sentence' => ['Write to jane.doe+news@example.com today', 'jane.doe+news@example.com'],
        'start' => ['a@b.co is mine', 'a@b.co'],
        'end' => ['mail: user_1@sub.example.org', 'user_1@sub.example.org'],
        'comma' => ['(test@example.net), ok', 'test@example.net'],
        'period' => ['It is first.last@example.de.', 'first.last@example.de'],
        'angle' => ['From: <ops@example.io>', 'ops@example.io'],
    ]);

    it('ignores things that only look like addresses', function (string $text): void {
        expect(foundTypes($text))->not->toContain('EMAIL');
    })->with([
        'no tld' => ['user@localhost'],
        'at sign only' => ['meet @ 5pm'],
        'handle' => ['follow @laravel on social'],
        'version' => ['package@1.2.3'],
    ]);

    it('validates single values', function (): void {
        $detector = new EmailDetector;

        expect($detector->isValid('a@b.com'))->toBeTrue()
            ->and($detector->isValid('a@b'))->toBeFalse()
            ->and($detector->isValid('a@b.com x'))->toBeFalse()
            ->and($detector->isValid(str_repeat('a', 65).'@b.com'))->toBeFalse();
    });
});

describe('CREDIT_CARD', function (): void {
    it('finds Luhn-valid cards of the main schemes, with and without separators', function (string $prefix, int $length): void {
        $card = Fake::card($prefix, $length);
        $spaced = trim(chunk_split($card, 4, ' '));
        $dashed = trim(chunk_split($card, 4, '-'), '-');

        expect(found("Card: {$card}.")['CREDIT_CARD'] ?? [])->toBe([$card])
            ->and(found("pay with {$spaced} please")['CREDIT_CARD'] ?? [])->toBe([$spaced])
            ->and(found("{$dashed}")['CREDIT_CARD'] ?? [])->toBe([$dashed]);
    })->with([
        'visa' => ['4', 16],
        'visa 13' => ['4', 13],
        'mastercard' => ['53', 16],
        'mastercard 2-series' => ['2221', 16],
        'amex' => ['37', 15],
        'discover' => ['6011', 16],
        'jcb' => ['3530', 16],
        'unionpay' => ['62', 19],
        'rupay' => ['60', 16],
    ]);

    it('rejects a bad check digit, unknown prefixes and wrong lengths', function (): void {
        $card = Fake::card('4', 16);

        expect(foundTypes('card '.Fake::breakCheck($card)))->not->toContain('CREDIT_CARD')
            ->and(foundTypes('card '.Fake::card('1', 16)))->not->toContain('CREDIT_CARD')
            ->and(foundTypes('card '.Fake::card('34', 16)))->not->toContain('CREDIT_CARD')
            ->and(foundTypes('card '.Fake::card('4', 20)))->not->toContain('CREDIT_CARD');
    });

    it('scores higher with a context word', function (): void {
        $card = Fake::card();
        $detector = new CreditCardDetector;

        expect(detect($detector, "x {$card}")[0]->confidence)->toBe(0.95)
            ->and(detect($detector, "Kreditkarte {$card}")[0]->confidence)->toBe(1.0);
    });
});

describe('IBAN', function (): void {
    it('finds IBANs of several countries, compact and grouped', function (string $country): void {
        $iban = Fake::iban($country);
        $grouped = trim(chunk_split($iban, 4, ' '));

        expect(found("IBAN {$iban}, thanks")['IBAN'] ?? [])->toBe([$iban])
            ->and(found("Konto: {$grouped} AND MORE")['IBAN'] ?? [])->toBe([$grouped]);
    })->with(['DE', 'GB', 'FR', 'NL', 'IN' => 'AE', 'NO', 'MT']);

    it('rejects bad checksums, wrong lengths and unknown countries', function (): void {
        $iban = Fake::iban('DE');

        expect(foundTypes(Fake::breakCheck($iban)))->not->toContain('IBAN')
            ->and(foundTypes($iban.'1'))->not->toContain('IBAN')
            ->and(foundTypes('ZZ'.substr($iban, 2)))->not->toContain('IBAN')
            ->and(foundTypes(substr($iban, 0, -1)))->not->toContain('IBAN');
    });

    it('validates single values', function (): void {
        $iban = Fake::iban('DE');

        expect((new IbanDetector)->isValid($iban))->toBeTrue()
            ->and((new IbanDetector)->isValid(trim(chunk_split($iban, 4, ' '))))->toBeTrue()
            ->and((new IbanDetector)->isValid($iban.' X'))->toBeFalse();
    });
});

describe('IP_ADDRESS', function (): void {
    it('finds IPv4 and IPv6 addresses', function (): void {
        $detector = new IpAddressDetector;

        expect(array_map(fn ($f) => $f->value, detect($detector, 'client 192.0.2.44 and 2001:db8::8a2e:370:7334 connected')))
            ->toBe(['192.0.2.44', '2001:db8::8a2e:370:7334']);
    });

    it('ignores invalid octets, versions and times', function (): void {
        $detector = new IpAddressDetector;

        expect(detect($detector, 'v1.2.3, 999.1.1.1, 10:30, 1.2.3.4.5'))->toBe([]);
    });
});
