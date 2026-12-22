<?php

declare(strict_types=1);

use Ladumor\Veil\Packs\US\EinDetector;
use Ladumor\Veil\Packs\US\ItinDetector;
use Ladumor\Veil\Packs\US\PhoneDetector;
use Ladumor\Veil\Packs\US\SsnDetector;
use Ladumor\Veil\Packs\US\UnitedStatesPack;
use Ladumor\Veil\Tests\Support\Fake;

beforeEach(fn () => $this->veil(['countries' => ['US']]));

it('exposes its code and detectors', function (): void {
    expect((new UnitedStatesPack)->code())->toBe('US')
        ->and(array_map(fn ($d) => $d->type(), (new UnitedStatesPack)->detectors()))->toBe(['US_SSN', 'US_ITIN', 'US_EIN', 'US_PHONE']);
});

describe('US_SSN', function (): void {
    it('finds dashed SSNs anywhere', function (string $template): void {
        $ssn = Fake::ssn();

        expect(found(sprintf($template, $ssn))['US_SSN'] ?? [])->toBe([$ssn]);
    })->with(['My SSN is %s.', '%s', '(%s)', 'ssn:%s', 'number %s, thanks']);

    it('needs a context word without dashes', function (): void {
        $ssn = Fake::ssn();
        $compact = str_replace('-', '', $ssn);
        $spaced = str_replace('-', ' ', $ssn);

        expect(found("ref {$compact}"))->toBe([])
            ->and(found("SSN {$compact}")['US_SSN'] ?? [])->toBe([$compact])
            ->and(found("social security number: {$spaced}")['US_SSN'] ?? [])->toBe([$spaced]);
    });

    it('rejects never-issued areas, groups, serials and known sample numbers', function (string $value): void {
        expect((new SsnDetector)->isValid($value))->toBeFalse()
            ->and(found("SSN {$value}"))->toBe([]);
    })->with(['000-12-3456', '666-12-3456', '900-12-3456', '987-65-4320', '123-00-4567', '123-45-0000', '078-05-1120', '457-55-5462', '219-09-9999', '123-45-678', '1234-56-789']);

    it('rejects mixed separators', function (): void {
        expect(found('SSN 123-45 6789'))->toBe([]);
    });

    it('scores context higher', function (): void {
        $ssn = Fake::ssn();

        expect(detect(new SsnDetector, "x {$ssn}")[0]->confidence)->toBe(0.7)
            ->and(detect(new SsnDetector, "SSN {$ssn}")[0]->confidence)->toBe(0.85);
    });
});

describe('US_ITIN', function (): void {
    it('finds ITINs in IRS group ranges', function (): void {
        for ($i = 0; $i < 50; $i++) {
            $itin = Fake::itin();
            expect(found("ITIN {$itin}"))->toBe(['US_ITIN' => [$itin]]);
        }
    });

    it('rejects groups outside the IRS ranges and areas not starting with 9', function (string $value): void {
        expect((new ItinDetector)->isValid($value))->toBeFalse();
    })->with(['912-49-1234', '912-66-1234', '912-69-1234', '912-89-1234', '912-93-1234', '812-70-1234']);

    it('scores dashed ITINs 0.7 without context and excludes the advertising block', function (): void {
        expect(detect(new ItinDetector, 'ref 912-70-1234')[0]->confidence)->toBe(0.7)
            ->and((new ItinDetector)->isValid('987-65-4321'))->toBeFalse()
            ->and((new ItinDetector)->isValid('987-64-4321'))->toBeTrue();
    });

    it('needs context without dashes', function (): void {
        expect(found('ref 912701234'))->toBe([])
            ->and(found('ITIN 912701234')['US_ITIN'] ?? [])->toBe(['912701234']);
    });
});

describe('US_EIN', function (): void {
    it('always needs a context word', function (): void {
        $ein = Fake::ein();

        expect(found("ref {$ein}"))->toBe([])
            ->and(found("EIN: {$ein}")['US_EIN'] ?? [])->toBe([$ein])
            ->and(found('employer identification number '.str_replace('-', '', $ein))['US_EIN'] ?? [])->toBe([str_replace('-', '', $ein)]);
    });

    it('rejects prefixes the IRS does not assign', function (string $prefix): void {
        expect((new EinDetector)->isValid($prefix.'-1234567'))->toBeFalse();
    })->with(['00', '07', '08', '09', '17', '18', '19', '28', '29', '49', '69', '70', '78', '79', '89', '96', '97']);

    it('validates single values', function (): void {
        expect((new EinDetector)->isValid('12-3456789'))->toBeTrue()
            ->and((new EinDetector)->isValid('12-345678'))->toBeFalse();
    });
});

describe('US_PHONE', function (): void {
    it('finds NANP numbers in common formats', function (string $value): void {
        expect(found("Call {$value} now")['US_PHONE'] ?? [])->toBe([$value]);
    })->with(['(415) 555-0132', '415-555-0132', '415.555.0132', '+1 415 555 0132', '1-415-555-0132', '+14155550132', '415 555 0132']);

    it('needs context for a bare 10-digit number', function (): void {
        expect(found('Order 4155550132'))->toBe([])
            ->and(found('phone 4155550132')['US_PHONE'] ?? [])->toBe(['4155550132']);
    });

    it('rejects area codes or exchanges starting 0/1 and N11 codes', function (string $value): void {
        expect((new PhoneDetector)->isValid($value))->toBeFalse();
    })->with(['(015) 555-0132', '(415) 155-0132', '(911) 555-0132', '(415) 411-0132', '415-555-013']);

    it('generates and validates fake numbers', function (): void {
        for ($i = 0; $i < 50; $i++) {
            $phone = Fake::usPhone();
            $digits = preg_replace('/\D/', '', $phone);

            if (substr($digits, 1, 2) === '11' || substr($digits, 4, 2) === '11') {
                continue;
            }

            expect(found("tel {$phone}")['US_PHONE'] ?? [])->toBe([$phone]);
        }
    });
});

it('keeps SSN and ITIN apart', function (): void {
    expect(found('SSN 123-45-6789 and ITIN 912-70-1234'))->toBe(['US_SSN' => ['123-45-6789'], 'US_ITIN' => ['912-70-1234']]);
});
