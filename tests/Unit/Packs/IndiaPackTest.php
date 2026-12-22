<?php

declare(strict_types=1);

use Ladumor\Veil\Checksums\Verhoeff;
use Ladumor\Veil\Facades\Veil;
use Ladumor\Veil\Packs\IN\AadhaarDetector;
use Ladumor\Veil\Packs\IN\DrivingLicenceDetector;
use Ladumor\Veil\Packs\IN\GstinDetector;
use Ladumor\Veil\Packs\IN\IfscDetector;
use Ladumor\Veil\Packs\IN\IndiaPack;
use Ladumor\Veil\Packs\IN\MobileDetector;
use Ladumor\Veil\Packs\IN\PanDetector;
use Ladumor\Veil\Packs\IN\PassportDetector;
use Ladumor\Veil\Packs\IN\UpiDetector;
use Ladumor\Veil\Packs\IN\VoterIdDetector;
use Ladumor\Veil\Tests\Support\Fake;

beforeEach(fn () => $this->veil(['countries' => ['IN']]));

it('exposes its code and detectors', function (): void {
    $pack = new IndiaPack;

    expect($pack->code())->toBe('IN')
        ->and(array_map(fn ($d) => $d->type(), $pack->detectors()))
        ->toBe(['IN_AADHAAR', 'IN_PAN', 'IN_GSTIN', 'IN_UPI', 'IN_IFSC', 'IN_MOBILE', 'IN_VOTER_ID', 'IN_PASSPORT', 'IN_DRIVING_LICENCE']);
});

describe('IN_AADHAAR', function (): void {
    it('finds valid numbers in every position and format', function (string $template, string $format): void {
        $number = Fake::aadhaar();
        $value = match ($format) {
            'compact' => $number,
            'spaced' => trim(chunk_split($number, 4, ' ')),
            'dashed' => trim(chunk_split($number, 4, '-'), '-'),
        };

        expect(found(sprintf($template, $value))['IN_AADHAAR'] ?? [])->toBe([$value]);
    })->with([
        'sentence' => 'My Aadhaar is %s, please verify.',
        'start' => '%s is my number',
        'end' => 'number: %s',
        'brackets' => '(%s)',
        'hindi' => 'मेरा आधार नंबर %s है',
    ])->with(['compact', 'spaced', 'dashed']);

    it('scores 1.0 with a context word and 0.95 without', function (): void {
        $number = Fake::aadhaar();

        expect(detect(new AadhaarDetector, "Aadhaar {$number}")[0]->confidence)->toBe(1.0)
            ->and(detect(new AadhaarDetector, "id {$number}")[0]->confidence)->toBe(0.95)
            ->and(detect(new AadhaarDetector, "आधार: {$number}")[0]->confidence)->toBe(1.0);
    });

    it('rejects bad checksums, first digit 0/1, palindromes, wrong lengths and mixed separators', function (): void {
        $number = Fake::aadhaar();
        $detector = new AadhaarDetector;

        expect($detector->isValid($number))->toBeTrue()
            ->and($detector->isValid(Fake::breakCheck($number)))->toBeFalse()
            ->and($detector->isValid('1'.substr($number, 1)))->toBeFalse()
            ->and($detector->isValid(substr($number, 0, 11)))->toBeFalse()
            ->and($detector->isValid($number.'1'))->toBeFalse()
            ->and(detect($detector, substr($number, 0, 4).' '.substr($number, 4, 4).'-'.substr($number, 8)))->toBe([]);

        // A Verhoeff-valid palindrome is still rejected.
        for ($i = 0; $i < 100000; $i++) {
            $half = (string) mt_rand(2, 9).Fake::digits(5);
            $candidate = $half.strrev($half);

            if (Verhoeff::isValid($candidate)) {
                expect($detector->isValid($candidate))->toBeFalse();
                break;
            }
        }
    });

    it('never re-detects the masked form', function (): void {
        expect(found('Aadhaar XXXX XXXX 1234'))->toBe([]);
    });
});

describe('IN_PAN', function (): void {
    it('finds PANs for every holder type', function (string $holder): void {
        $pan = Fake::pan($holder);

        expect(found("PAN: {$pan}.")['IN_PAN'] ?? [])->toBe([$pan]);
    })->with(str_split(PanDetector::HOLDER_TYPES));

    it('finds PANs at the edges, near punctuation and with Hindi context', function (): void {
        $pan = Fake::pan();

        expect(found($pan)['IN_PAN'] ?? [])->toBe([$pan])
            ->and(found("\"{$pan}\"")['IN_PAN'] ?? [])->toBe([$pan])
            ->and(detect(new PanDetector, "पैन {$pan}")[0]->confidence)->toBe(0.85)
            ->and(detect(new PanDetector, "id {$pan}")[0]->confidence)->toBe(0.7);
    });

    it('rejects wrong holder types, 0000, wrong lengths and lowercase', function (): void {
        $detector = new PanDetector;

        expect($detector->isValid('ABCPE1234F'))->toBeTrue()
            ->and($detector->isValid('ABCDE1234F'))->toBeFalse()
            ->and($detector->isValid('ABCPE0000F'))->toBeFalse()
            ->and($detector->isValid('ABCPE1234'))->toBeFalse()
            ->and($detector->isValid('ABCPE12345F'))->toBeFalse()
            ->and(found('XABCPE1234F'))->toBe([])
            ->and(found('abcpe1234f'))->toBe([]);
    });
});

describe('IN_GSTIN', function (): void {
    it('finds valid GSTINs and wins over the PAN inside', function (): void {
        $gstin = Fake::gstin();

        expect(found("GSTIN {$gstin} registered"))->toBe(['IN_GSTIN' => [$gstin]])
            ->and(detect(new GstinDetector, "gst {$gstin}")[0]->confidence)->toBe(1.0);
    });

    it('accepts every listed state code', function (string $state): void {
        expect((new GstinDetector)->isValid(Fake::gstin(state: $state)))->toBeTrue();
    })->with(GstinDetector::STATE_CODES);

    it('rejects bad checksums, unknown states, invalid embedded PANs and a missing Z', function (): void {
        $detector = new GstinDetector;
        $gstin = Fake::gstin();

        $noZ = substr($gstin, 0, 13).'Y'.substr($gstin, 14);
        $badPan = substr(Fake::gstin(pan: 'ABCDE1234F'), 0);

        expect($detector->isValid(Fake::breakCheck($gstin)))->toBeFalse()
            ->and($detector->isValid(Fake::gstin(state: '40')))->toBeFalse()
            ->and($detector->isValid($badPan))->toBeFalse()
            ->and($detector->isValid($noZ))->toBeFalse()
            ->and($detector->isValid(substr($gstin, 0, 14)))->toBeFalse();
    });

    it('still finds the PAN when the GSTIN around it is invalid but separated', function (): void {
        $pan = Fake::pan();

        expect(found("PAN {$pan} / GST pending"))->toBe(['IN_PAN' => [$pan]]);
    });
});

describe('IN_UPI', function (): void {
    it('finds VPAs with a known PSP handle', function (string $vpa): void {
        expect(found("Pay to {$vpa}, thanks")['IN_UPI'] ?? [])->toBe([$vpa]);
    })->with(['ravi.k@okhdfcbank', 'shop-99@ybl', '9876543210@paytm', 'name_1@oksbi', 'a.b@upi']);

    it('requires a context word for unknown handles', function (): void {
        expect(found('ping someone@mybank'))->toBe([])
            ->and(found('UPI ID: someone@mybank')['IN_UPI'] ?? [])->toBe(['someone@mybank']);
    });

    it('never claims e-mail addresses', function (): void {
        expect(found('write to ravi@okhdfcbank.com'))->toBe(['EMAIL' => ['ravi@okhdfcbank.com']])
            ->and(found('UPI or mail: ravi@gmail.com'))->toBe(['EMAIL' => ['ravi@gmail.com']]);
    });

    it('validates single values', function (): void {
        expect((new UpiDetector)->isValid('ravi@ybl'))->toBeTrue()
            ->and((new UpiDetector)->isValid('ravi'))->toBeFalse();
    });
});

describe('IN_IFSC', function (): void {
    it('finds codes and scores context higher', function (): void {
        $ifsc = Fake::ifsc();

        expect(found("IFSC: {$ifsc}")['IN_IFSC'] ?? [])->toBe([$ifsc])
            ->and(detect(new IfscDetector, "IFSC {$ifsc}")[0]->confidence)->toBe(0.85)
            ->and(detect(new IfscDetector, "x {$ifsc}")[0]->confidence)->toBe(0.6);
    });

    it('requires the fifth character to be 0', function (): void {
        expect((new IfscDetector)->isValid('SBIN0001234'))->toBeTrue()
            ->and((new IfscDetector)->isValid('SBIN1001234'))->toBeFalse()
            ->and((new IfscDetector)->isValid('SBIN000123'))->toBeFalse();
    });
});

describe('IN_MOBILE', function (): void {
    it('finds numbers with prefixes and groupings', function (string $template): void {
        $mobile = Fake::inMobile();
        $value = sprintf($template, substr($mobile, 0, 5), substr($mobile, 5), substr($mobile, 0, 3), substr($mobile, 3, 3), substr($mobile, 6));

        expect(found("Reach me on {$value} today")['IN_MOBILE'] ?? [])->toBe([$value]);
    })->with([
        '+91 %1$s %2$s',
        '+91-%1$s%2$s',
        '+91%1$s%2$s',
        '0091 %1$s %2$s',
        '91 %1$s%2$s',
        '0%1$s %2$s',
        '%1$s %2$s',
        '%1$s-%2$s',
        '%3$s %4$s %5$s',
    ]);

    it('needs context for a bare 10-digit number', function (): void {
        $mobile = Fake::inMobile();

        expect(found("Order {$mobile}"))->toBe([])
            ->and(found("mobile {$mobile}")['IN_MOBILE'] ?? [])->toBe([$mobile])
            ->and(found("मोबाइल: {$mobile}")['IN_MOBILE'] ?? [])->toBe([$mobile]);
    });

    it('rejects numbers starting 0-5 and wrong lengths', function (): void {
        $detector = new MobileDetector;

        expect($detector->isValid('+91 98765 43210'))->toBeTrue()
            ->and($detector->isValid('5876543210'))->toBeFalse()
            ->and($detector->isValid('987654321'))->toBeFalse()
            ->and($detector->isValid('98765432101'))->toBeFalse();
    });
});

describe('IN_VOTER_ID', function (): void {
    it('needs a context word', function (): void {
        $epic = Fake::epic();

        expect(found("ref {$epic}"))->toBe([])
            ->and(found("Voter ID: {$epic}")['IN_VOTER_ID'] ?? [])->toBe([$epic])
            ->and(found("मतदाता पहचान पत्र {$epic}")['IN_VOTER_ID'] ?? [])->toBe([$epic]);
    });

    it('checks the Luhn digit', function (): void {
        $epic = Fake::epic();

        expect((new VoterIdDetector)->isValid($epic))->toBeTrue()
            ->and((new VoterIdDetector)->isValid(Fake::breakCheck($epic)))->toBeFalse()
            ->and(found('EPIC '.Fake::breakCheck($epic)))->toBe([]);
    });
});

describe('IN_PASSPORT', function (): void {
    it('needs a context word', function (): void {
        $passport = Fake::inPassport();

        expect(found("ref {$passport}"))->toBe([])
            ->and(found("Passport no: {$passport}")['IN_PASSPORT'] ?? [])->toBe([$passport])
            ->and(found("my passport number is {$passport}.")['IN_PASSPORT'] ?? [])->toBe([$passport])
            ->and(found("पासपोर्ट {$passport}")['IN_PASSPORT'] ?? [])->toBe([$passport])
            ->and(detect(new PassportDetector, "passport {$passport}")[0]->confidence)->toBe(0.85);
    });

    it('accepts a space after the letter', function (): void {
        $passport = Fake::inPassport();
        $spaced = $passport[0].' '.substr($passport, 1);

        expect(found("passport {$spaced}")['IN_PASSPORT'] ?? [])->toBe([$spaced]);
    });

    it('rejects wrong lengths, lowercase, all zeros and longer codes', function (): void {
        $detector = new PassportDetector;

        expect($detector->isValid('A1234567'))->toBeTrue()
            ->and($detector->isValid('A123456'))->toBeFalse()
            ->and($detector->isValid('A12345678'))->toBeFalse()
            ->and($detector->isValid('a1234567'))->toBeFalse()
            ->and($detector->isValid('A0000000'))->toBeFalse()
            ->and(found('passport AB1234567'))->toBe([])
            ->and(found('passport A1234567B'))->toBe([]);
    });
});

describe('IN_DRIVING_LICENCE', function (): void {
    it('finds licences in the usual formats', function (string $template): void {
        $dl = Fake::inDrivingLicence();
        $value = sprintf($template, substr($dl, 0, 2), substr($dl, 2, 2), substr($dl, 4, 4), substr($dl, 8));

        expect(found("My licence is {$value}, thanks")['IN_DRIVING_LICENCE'] ?? [])->toBe([$value]);
    })->with([
        'compact' => '%s%s%s%s',
        'space after RTO' => '%s%s %s%s',
        'dashed' => '%s-%s-%s-%s',
        'spaced' => '%s %s %s %s',
        'dash after state' => '%s-%s%s%s',
    ]);

    it('scores 0.85 with a context word and 0.7 without', function (): void {
        $dl = Fake::inDrivingLicence();

        expect(detect(new DrivingLicenceDetector, "DL no {$dl}")[0]->confidence)->toBe(0.85)
            ->and(detect(new DrivingLicenceDetector, "ड्राइविंग लाइसेंस {$dl}")[0]->confidence)->toBe(0.85)
            ->and(detect(new DrivingLicenceDetector, "x {$dl}")[0]->confidence)->toBe(0.7);
    });

    it('accepts every listed state code', function (string $state): void {
        expect((new DrivingLicenceDetector)->isValid(Fake::inDrivingLicence(state: $state)))->toBeTrue();
    })->with(DrivingLicenceDetector::STATE_CODES);

    it('rejects unknown states, RTO 00, impossible years, zero serials and wrong lengths', function (): void {
        $detector = new DrivingLicenceDetector;
        $nextYear = (int) date('Y') + 1;

        expect($detector->isValid('MH1420110012345'))->toBeTrue()
            ->and($detector->isValid('MH-14-2011-0012345'))->toBeTrue()
            ->and($detector->isValid('XX1420110012345'))->toBeFalse()
            ->and($detector->isValid('BH1420110012345'))->toBeFalse()
            ->and($detector->isValid('MH0020110012345'))->toBeFalse()
            ->and($detector->isValid('MH1419490012345'))->toBeFalse()
            ->and($detector->isValid("MH14{$nextYear}0012345"))->toBeFalse()
            ->and($detector->isValid('MH1420110000000'))->toBeFalse()
            ->and($detector->isValid('MH142011001234'))->toBeFalse()
            ->and($detector->isValid('MH14201100123456'))->toBeFalse()
            ->and($detector->isValid('mh1420110012345'))->toBeFalse()
            ->and(found('MH1420110012345678'))->toBe([]);
    });

    it('does not take a vehicle number for a licence', function (): void {
        expect(found('Car MH 12 AB 1234'))->toBe([]);
    });
});

it('masks a mixed Indian message', function (): void {
    $pan = Fake::pan();
    $aadhaar = Fake::aadhaar();
    $gstin = Fake::gstin();

    $passport = Fake::inPassport();
    $dl = Fake::inDrivingLicence();

    $result = Veil::mask("PAN {$pan}, Aadhaar {$aadhaar}, GSTIN {$gstin}, passport {$passport}, DL {$dl}, mail a@b.com", vault: 'in');

    expect($result->text)->toBe('PAN <IN_PAN_1>, Aadhaar <IN_AADHAAR_1>, GSTIN <IN_GSTIN_1>, passport <IN_PASSPORT_1>, DL <IN_DRIVING_LICENCE_1>, mail <EMAIL_1>');
});
