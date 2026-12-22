<?php

declare(strict_types=1);

use Ladumor\Veil\Checksums\Luhn;
use Ladumor\Veil\Checksums\Verhoeff;
use Ladumor\Veil\Facades\Veil;
use Ladumor\Veil\Tests\Support\Fake;

describe('card vs phone', function (): void {
    it('reports a card number as one card, never as phone numbers inside it', function (string $separator): void {
        for ($i = 0; $i < 100; $i++) {
            $card = Fake::card(['4', '53', '6011', '62', '60'][$i % 5], 16);
            $value = trim(chunk_split($card, 4, $separator), $separator);

            // "phone" and "mobile" are context words for every phone detector.
            expect(found("phone or mobile? no, card {$value}"))->toBe(['CREDIT_CARD' => [$value]]);
        }
    })->with(['compact' => '', 'spaced' => ' ', 'dashed' => '-']);

    it('reports phone numbers as phones, never as cards', function (): void {
        for ($i = 0; $i < 100; $i++) {
            $in = '+91 '.Fake::inMobile();
            $us = Fake::usPhone();
            $digits = (string) preg_replace('/\D/', '', $us);

            if (substr($digits, 1, 2) === '11' || substr($digits, 4, 2) === '11') {
                continue;
            }

            $types = foundTypes("call {$in} or {$us}");

            expect($types)->not->toContain('CREDIT_CARD')
                ->and($types)->toContain('IN_MOBILE')
                ->and($types)->toContain('US_PHONE');
        }
    });

    it('keeps a phone and a card that sit next to each other apart', function (): void {
        $card = Fake::card();
        $mobile = Fake::inMobile();

        expect(found("card {$card}, mobile {$mobile}"))->toBe(['CREDIT_CARD' => [$card], 'IN_MOBILE' => [$mobile]]);
    });
});

describe('card vs Aadhaar', function (): void {
    it('lets the Aadhaar win a 12-digit number that is also a valid Maestro card when the context says Aadhaar', function (): void {
        // Find a number that passes Verhoeff (Aadhaar) and Luhn (12-digit Maestro, prefix 56-69).
        for ($i = 0; $i < 200000; $i++) {
            $payload = (string) mt_rand(56, 69).Fake::digits(9);
            $number = $payload.Verhoeff::checkDigit($payload);

            if (Luhn::isValid($number) && $number !== strrev($number)) {
                break;
            }
        }

        expect(Luhn::isValid($number))->toBeTrue()
            ->and(found("Aadhaar {$number}"))->toBe(['IN_AADHAAR' => [$number]]);
    });
});

describe('IBAN vs digits', function (): void {
    it('reports an IBAN as one IBAN, never as cards, phones or tax ids inside it', function (string $country, string $separator): void {
        for ($i = 0; $i < 100; $i++) {
            $iban = Fake::iban($country);
            $value = trim(chunk_split($iban, 4, $separator));

            expect(found("Please pay to {$value} today, phone me after"))->toBe(['IBAN' => [$value]]);
        }
    })->with(['DE', 'GB', 'FR', 'NL'])->with(['compact' => '', 'spaced' => ' ']);

    it('still finds a separate number next to an IBAN', function (): void {
        $iban = Fake::iban('DE');
        $ssn = Fake::ssn();

        expect(found("IBAN {$iban} and SSN {$ssn}"))->toBe(['IBAN' => [$iban], 'US_SSN' => [$ssn]]);
    });
});

describe('GSTIN vs PAN', function (): void {
    it('masks a GSTIN as one placeholder and a separate PAN as another', function (): void {
        $pan = Fake::pan('C');
        $gstin = Fake::gstin($pan);

        $result = Veil::mask("GSTIN {$gstin}, PAN {$pan}", vault: 'overlap');

        expect($result->text)->toBe('GSTIN <IN_GSTIN_1>, PAN <IN_PAN_1>');
    });
});
