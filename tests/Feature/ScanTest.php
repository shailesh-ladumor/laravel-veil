<?php

declare(strict_types=1);

use Ladumor\Veil\Detectors\Global\IpAddressDetector;
use Ladumor\Veil\Exceptions\VeilException;
use Ladumor\Veil\Tests\Support\Fake;
use Ladumor\Veil\Veil;

it('finds nothing in ordinary business text', function (): void {
    $text = <<<'TXT'
        Thanks for your order #4829173650 placed on 2024-03-15. Invoice INV-2024-00981 totals
        EUR 1.249,99 (USD 1,349.50) incl. 19% VAT. Your parcel 1Z 999 AA1 01 2345 6784 ships from
        warehouse 12 on 15.03.2024 at 10:45. Reference: PO-77812, SKU 8842-113-09, batch 2024/03/7731.
        Call-off quantity 250 units, unit price 4.99, discount code SPRING24. Room 1204, floor 12.
        Version 3.14.159 was released on 1 April 2024; build 20240401.1200 passed 1,024 tests.
        Ticket 2025-118842 was closed after 3 days. Meeting at 9:30 in Hall B, seats 100-250.
        Population 1,428,627,663 as of 2023; GDP growth 6.3% year over year; ISBN 978-0-306-40615-7.
        TXT;

    expect(found($text))->toBe([]);
});

it('ignores placeholders that were already written', function (): void {
    expect(found('My PAN is <IN_PAN_1> and email is <EMAIL_2>'))->toBe([]);
});

it('skips disabled types', function (): void {
    $this->veil(['disabled_types' => ['EMAIL']]);

    expect(foundTypes('a@b.com'))->toBe([]);
});

it('honours min_confidence', function (): void {
    $this->veil(['min_confidence' => 0.4]);

    expect(foundTypes('Order 9876543210'))->toContain('IN_MOBILE');
});

it('lets config override context words', function (): void {
    $this->veil(['context_words' => ['US_EIN' => ['firmennummer']]]);
    $ein = Fake::ein();

    expect(foundTypes("EIN {$ein}"))->toBe([])
        ->and(foundTypes("Firmennummer {$ein}"))->toBe(['US_EIN']);
});

it('runs only the configured countries', function (): void {
    $this->veil(['countries' => ['US']]);

    expect(foundTypes('PAN ABCPE1234F'))->toBe([]);
});

it('accepts detector classes in the global list', function (): void {
    $this->veil(['global' => [IpAddressDetector::class]]);

    expect(foundTypes('ip 192.0.2.1'))->toBe(['IP_ADDRESS']);
});

it('fails clearly on unknown packs and global detectors', function (): void {
    expect(fn () => $this->veil(['countries' => ['XX']])->scan('hello'))->toThrow(VeilException::class)
        ->and(fn () => $this->veil(['countries' => [], 'global' => ['nope']])->scan('hello'))->toThrow(VeilException::class);
});

it('returns nothing for blank text', function (): void {
    expect(app(Veil::class)->scan("  \n "))->toBe([]);
});
