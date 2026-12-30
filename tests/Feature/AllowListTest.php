<?php

declare(strict_types=1);

use Ladumor\Veil\Exceptions\VeilException;
use Ladumor\Veil\Facades\Veil;
use Ladumor\Veil\Tests\Support\Fake;

it('never masks an allowed value, ignoring case, spaces and dashes', function (): void {
    $this->veil(['allow' => ['Support@Example.com', '4242-4242-4242-4242']]);

    $masked = Veil::mask('Mail support@example.com or me@example.org, test card 4242 4242 4242 4242', mode: 'redact');

    expect($masked->text)->toBe('Mail support@example.com or [EMAIL], test card 4242 4242 4242 4242')
        ->and(Veil::isAllowed('SUPPORT@EXAMPLE.COM'))->toBeTrue()
        ->and(Veil::isAllowed('me@example.org'))->toBeFalse();
});

it('never masks values matching an allow pattern', function (): void {
    $this->veil(['allow_patterns' => ['/@example\.com$/i']]);

    expect(found('Ask jane@example.com or ops@example.org'))->toBe(['EMAIL' => ['ops@example.org']]);
});

it('leaves an allowed value whole instead of masking a shorter match inside it', function (): void {
    $card = Fake::card();
    $this->veil(['countries' => ['IN'], 'allow' => [$card]]);

    expect(Veil::mask("Card {$card}", mode: 'redact')->text)->toBe("Card {$card}");
});

it('applies to secrets and custom patterns too', function (): void {
    $this->veil([
        'patterns' => ['CUSTOMER_ID' => '/\bCUST-\d{6}\b/'],
        'allow' => ['CUST-000000', 'changeme123'],
    ]);

    expect(found('Demo CUST-000000, real CUST-482913, DB_PASSWORD=changeme123'))
        ->toBe(['CUSTOMER_ID' => ['CUST-482913']]);
});

it('explains a bad allow pattern', function (): void {
    expect(fn () => $this->veil(['allow_patterns' => ['/(oops/']]))
        ->toThrow(VeilException::class, 'not a valid regular expression');
});

it('shows allowed values in veil:scan', function (): void {
    config()->set('veil.allow', ['support@example.com']);

    $this->artisan('veil:scan', ['text' => 'Mail support@example.com or me@example.org'])
        ->expectsTable(['Type', 'Value', 'Position', 'Confidence'], [
            ['EMAIL', 'me@example.org', '28-42', '0.95'],
        ])
        ->expectsOutputToContain('Kept by the allow-list:')
        ->expectsOutputToContain('support@example.com')
        ->assertSuccessful();

    $this->artisan('veil:scan', ['text' => 'Only support@example.com'])
        ->expectsOutputToContain('No personal data found.')
        ->expectsOutputToContain('Kept by the allow-list:')
        ->assertSuccessful();
});
