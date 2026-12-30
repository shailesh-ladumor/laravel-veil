<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use Ladumor\Veil\Exceptions\VeilException;
use Ladumor\Veil\Facades\Veil;

it('masks and restores a custom pattern like any built-in type', function (): void {
    $this->veil(['patterns' => ['CUSTOMER_ID' => '/\bCUST-\d{6}\b/']]);

    $masked = Veil::mask('Refund CUST-482913 and CUST-100200, then CUST-482913 again', vault: 'chat:1');

    expect($masked->text)->toBe('Refund <CUSTOMER_ID_1> and <CUSTOMER_ID_2>, then <CUSTOMER_ID_1> again')
        ->and($masked->findings[0]->confidence)->toBe(0.9)
        ->and(Veil::unmask('Done for <CUSTOMER_ID_2>.', 'chat:1'))->toBe('Done for CUST-100200.')
        ->and(Veil::mask('CUST-482913', mode: 'redact')->text)->toBe('[CUSTOMER_ID]');
});

it('accepts lowercase and dashed type names', function (): void {
    $this->veil(['patterns' => ['employee-code' => '/\bE\d{5}\b/']]);

    expect(foundTypes('Ask E12345'))->toBe(['EMPLOYEE_CODE']);
});

it('supports context words, required context and a confidence', function (): void {
    $this->veil(['patterns' => [
        'EMPLOYEE_CODE' => [
            'pattern' => '/\bE\d{5}\b/',
            'context' => ['employee', 'staff'],
            'requires_context' => true,
            'confidence' => 0.8,
        ],
    ]]);

    expect(found('Model E12345 is in stock'))->toBe([])
        ->and(found('Employee E12345 is on leave'))->toBe(['EMPLOYEE_CODE' => ['E12345']])
        ->and(app(Ladumor\Veil\Veil::class)->scan('staff E12345')[0]->confidence)->toBe(0.8);
});

it('masks only the named group "value"', function (): void {
    $this->veil(['patterns' => ['ORDER_REF' => '/order (?<value>\d{8})/i']]);

    expect(Veil::mask('Order 12345678 shipped', mode: 'redact')->text)->toBe('Order [ORDER_REF] shipped');
});

it('takes a span from a built-in type and loses to a longer match', function (): void {
    $this->veil(['countries' => ['IN'], 'patterns' => ['TICKET' => '/\b\d{10}\b/']]);

    expect(foundTypes('Call 9876543210'))->toBe(['TICKET'])
        ->and(foundTypes('Write to support1234567890@example.com'))->toBe(['EMAIL']);
});

it('respects disabled_types and context_words for custom patterns', function (): void {
    $this->veil([
        'patterns' => ['CUSTOMER_ID' => ['pattern' => '/\bC\d{6}\b/', 'requires_context' => true]],
        'context_words' => ['CUSTOMER_ID' => ['kunde']],
    ]);

    expect(foundTypes('Kunde C123456'))->toBe(['CUSTOMER_ID']);

    $this->veil(['disabled_types' => ['CUSTOMER_ID']]);

    expect(foundTypes('Kunde C123456'))->toBe([]);
});

it('works as a validation rule', function (): void {
    $this->veil(['patterns' => ['CUSTOMER_ID' => '/\bCUST-\d{6}\b/']]);

    expect(Validator::make(['id' => 'CUST-123456'], ['id' => 'veil:customer-id'])->passes())->toBeTrue()
        ->and(Validator::make(['id' => 'CUST-12'], ['id' => 'veil:customer-id'])->passes())->toBeFalse();
});

it('explains a bad pattern', function (array $patterns, string $message): void {
    expect(fn () => $this->veil(['patterns' => $patterns])->scan('hello'))
        ->toThrow(VeilException::class, $message);
})->with([
    'no delimiters' => [['CUSTOMER_ID' => 'CUST-\d{6}'], 'not a valid regular expression'],
    'broken regex' => [['CUSTOMER_ID' => '/(CUST/'], 'not a valid regular expression'],
    'missing pattern' => [['CUSTOMER_ID' => ['context' => ['customer']]], 'not a valid regular expression'],
    'bad type' => [['1D' => '/x/'], 'must start with a letter'],
    'bad confidence' => [['CUSTOMER_ID' => ['pattern' => '/x/', 'confidence' => 2]], 'between 0 and 1'],
]);
