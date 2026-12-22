<?php

declare(strict_types=1);

use Ladumor\Veil\Checksums\Iso7064Mod11_10;
use Ladumor\Veil\Checksums\Luhn;
use Ladumor\Veil\Checksums\LuhnMod36;
use Ladumor\Veil\Checksums\Mod97;
use Ladumor\Veil\Checksums\Verhoeff;
use Ladumor\Veil\Tests\Support\Fake;

describe('Luhn', function (): void {
    it('accepts the ISO/IEC 7812 worked example', function (): void {
        expect(Luhn::isValid('79927398713'))->toBeTrue()
            ->and(Luhn::checkCharacter('7992739871'))->toBe('3');
    });

    it('rejects a wrong check digit, empty and non-digit input', function (): void {
        expect(Luhn::isValid('79927398710'))->toBeFalse()
            ->and(Luhn::isValid(''))->toBeFalse()
            ->and(Luhn::isValid('7992739871a'))->toBeFalse()
            ->and(Luhn::checksum('12a'))->toBeNull();
    });

    it('round-trips generated payloads and catches every single-digit error', function (): void {
        for ($i = 0; $i < 200; $i++) {
            $payload = Fake::digits(mt_rand(5, 18));
            $number = $payload.Luhn::checkCharacter($payload);

            expect(Luhn::isValid($number))->toBeTrue();

            $pos = mt_rand(0, strlen($number) - 1);
            $mutated = $number;
            $mutated[$pos] = (string) (((int) $number[$pos] + mt_rand(1, 9)) % 10);

            expect(Luhn::isValid($mutated))->toBeFalse();
        }
    });
});

describe('Luhn mod 36', function (): void {
    it('round-trips alphanumeric payloads', function (): void {
        for ($i = 0; $i < 200; $i++) {
            $payload = Fake::digits(2).Fake::letters(5).Fake::digits(4).Fake::letters(1).'1Z';
            $number = $payload.LuhnMod36::checkCharacter($payload);

            expect(LuhnMod36::isValid($number))->toBeTrue()
                ->and(LuhnMod36::isValid(Fake::breakCheck($number)))->toBeFalse();
        }
    });

    it('is case-insensitive and rejects characters outside the alphabet', function (): void {
        $payload = '27ABCPE1234F1Z';
        $number = $payload.LuhnMod36::checkCharacter($payload);

        expect(LuhnMod36::isValid(strtolower($number)))->toBeTrue()
            ->and(LuhnMod36::isValid('27ABCPE1234F1Z-'))->toBeFalse();
    });
});

describe('Verhoeff', function (): void {
    it('accepts the classic worked example 236 -> 3', function (): void {
        expect(Verhoeff::checkDigit('236'))->toBe('3')
            ->and(Verhoeff::isValid('2363'))->toBeTrue()
            ->and(Verhoeff::isValid('2364'))->toBeFalse();
    });

    it('catches single-digit errors and adjacent transpositions', function (): void {
        for ($i = 0; $i < 200; $i++) {
            $number = Fake::aadhaar();
            expect(Verhoeff::isValid($number))->toBeTrue();

            $pos = mt_rand(0, 10);

            if ($number[$pos] !== $number[$pos + 1]) {
                $swapped = $number;
                [$swapped[$pos], $swapped[$pos + 1]] = [$number[$pos + 1], $number[$pos]];
                expect(Verhoeff::isValid($swapped))->toBeFalse();
            }

            expect(Verhoeff::isValid(Fake::breakCheck($number)))->toBeFalse();
        }
    });

    it('rejects empty and non-digit input', function (): void {
        expect(Verhoeff::isValid(''))->toBeFalse()
            ->and(Verhoeff::checksum('12x'))->toBeNull();
    });
});

describe('Mod 97-10', function (): void {
    it('computes check digits that validate', function (): void {
        for ($i = 0; $i < 100; $i++) {
            $payload = Fake::digits(18).'DE';
            $number = $payload.Mod97::checkDigits($payload);

            expect(Mod97::isValid($number))->toBeTrue()
                ->and(Mod97::isValid(Fake::breakCheck($number)))->toBeFalse();
        }
    });

    it('handles letters and rejects junk', function (): void {
        expect(Mod97::checksum('A'))->toBe(10)
            ->and(Mod97::checksum('Z'))->toBe(35)
            ->and(Mod97::checksum(''))->toBeNull()
            ->and(Mod97::checksum('AB-12'))->toBeNull();
    });
});

describe('ISO 7064 Mod 11,10', function (): void {
    it('computes check digits that validate', function (): void {
        for ($i = 0; $i < 200; $i++) {
            $payload = Fake::digits(mt_rand(5, 12));
            $number = $payload.Iso7064Mod11_10::checkDigit($payload);

            expect(Iso7064Mod11_10::isValid($number))->toBeTrue()
                ->and(Iso7064Mod11_10::isValid(Fake::breakCheck($number)))->toBeFalse();
        }
    });

    it('rejects empty and non-digit input', function (): void {
        expect(Iso7064Mod11_10::isValid(''))->toBeFalse()
            ->and(Iso7064Mod11_10::checksum('1a'))->toBeNull();
    });
});
