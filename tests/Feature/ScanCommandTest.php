<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Ladumor\Veil\Contracts\Vault;

it('lists the findings and the masked text', function (): void {
    $this->artisan('veil:scan', ['text' => 'My PAN is ABCPE1234F and email is a@b.com'])
        ->expectsOutputToContain('IN, US, DE')
        ->expectsTable(['Type', 'Value', 'Position', 'Confidence'], [
            ['IN_PAN', 'ABCPE1234F', '10-20', '0.85'],
            ['EMAIL', 'a@b.com', '34-41', '0.95'],
        ])
        ->expectsOutputToContain('My PAN is <IN_PAN_1> and email is <EMAIL_1>')
        ->assertSuccessful();
});

it('uses the given countries instead of the configured ones', function (): void {
    $this->artisan('veil:scan', ['text' => 'NI number AB 12 34 56 C', '--country' => ['GB']])
        ->expectsTable(['Type', 'Value', 'Position', 'Confidence'], [
            ['GB_NINO', 'AB 12 34 56 C', '10-23', '0.85'],
        ])
        ->expectsOutputToContain('NI number <GB_NINO_1>')
        ->assertSuccessful();

    Artisan::call('veil:scan', ['text' => 'x', '--country' => ['GB', 'BR'], '--json' => true]);

    expect(json_decode(Artisan::output(), true)['countries'])->toBe(['GB', 'BR']);
});

it('says when nothing is found and lowers the threshold with --min', function (): void {
    $this->artisan('veil:scan', ['text' => 'Order 9876543210'])
        ->expectsOutputToContain('No personal data found.')
        ->assertSuccessful();

    $this->artisan('veil:scan', ['text' => 'Order 9876543210', '--min' => '0'])
        ->expectsOutputToContain('IN_MOBILE')
        ->assertSuccessful();
});

it('prints JSON', function (): void {
    Artisan::call('veil:scan', ['text' => 'mail a@b.com', '--json' => true]);

    $json = json_decode(Artisan::output(), true);

    expect($json['countries'])->toBe(['IN', 'US', 'DE'])
        ->and($json['findings'][0])->toMatchArray(['type' => 'EMAIL', 'value' => 'a@b.com', 'start' => 5, 'end' => 12])
        ->and($json['masked'])->toBe('mail <EMAIL_1>');
});

it('rejects empty text and a bad --min', function (): void {
    $this->artisan('veil:scan', ['text' => '  '])->assertFailed();
    $this->artisan('veil:scan', ['text' => 'x', '--min' => '2'])->assertFailed();
});

it('never writes to the configured vault', function (): void {
    $this->artisan('veil:scan', ['text' => 'mail a@b.com'])->assertSuccessful();

    expect(app(Vault::class)->all('veil:scan'))->toBe([]);
});
