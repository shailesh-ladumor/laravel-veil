<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Log;
use Illuminate\Support\HtmlString;
use Ladumor\Veil\Contracts\Vault;
use Ladumor\Veil\Logging\MaskPersonalData;
use Ladumor\Veil\Logging\MaskPersonalDataProcessor;
use Ladumor\Veil\Tests\Support\Fake;
use Ladumor\Veil\Vault\ArrayVault;
use Monolog\Handler\NullHandler;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use Monolog\LogRecord;

function record(string $message, array $context = [], array $extra = []): LogRecord
{
    return new LogRecord(new DateTimeImmutable, 'test', Level::Info, $message, $context, $extra);
}

it('redacts the message, nested context and extra', function (): void {
    $iban = Fake::iban('DE');
    $record = (new MaskPersonalDataProcessor)(record(
        'Customer a@b.com updated PAN ABCPE1234F',
        ['user' => ['email' => 'c@d.com', 'phone' => 'mobile +91 90000 00001', 'age' => 40], 'card' => '4111 1111 1111 1111'],
        ['ip' => 'none', 'note' => "IBAN {$iban}"],
    ));

    expect($record->message)->toBe('Customer [EMAIL] updated PAN [IN_PAN]')
        ->and($record->context)->toBe(['user' => ['email' => '[EMAIL]', 'phone' => 'mobile [IN_MOBILE]', 'age' => 40], 'card' => '[CREDIT_CARD]'])
        ->and($record->extra)->toBe(['ip' => 'none', 'note' => 'IBAN [IBAN]']);
});

it('never writes to the vault, even when the app is in tokenize mode', function (): void {
    $this->veil(['mode' => 'tokenize']);

    $record = (new MaskPersonalDataProcessor)(record('a@b.com'));

    expect($record->message)->toBe('[EMAIL]')
        ->and(app(Vault::class))->toBeInstanceOf(ArrayVault::class);
});

it('supports partial masking and leaves objects alone', function (): void {
    $exception = new RuntimeException('a@b.com');
    $record = (new MaskPersonalDataProcessor('mask'))(record('PAN ABCPE1234F', ['e' => $exception, 'n' => null, 's' => new HtmlString('x@y.com')]));

    expect($record->message)->toBe('PAN XXXXXX234F')
        ->and($record->context['e'])->toBe($exception)
        ->and($record->context['n'])->toBeNull()
        ->and($record->context['s'])->toBe('X@y.com');
});

it('masks numbers that are personal data', function (): void {
    $record = (new MaskPersonalDataProcessor)(record('x', ['card' => 4111111111111111, 'qty' => 3]));

    expect($record->context)->toBe(['card' => '[CREDIT_CARD]', 'qty' => 3]);
});

it('works as a log channel tap', function (): void {
    $handler = new TestHandler;

    config()->set('logging.channels.veil-test', [
        'driver' => 'monolog',
        'handler' => NullHandler::class,
        'tap' => [MaskPersonalData::class],
    ]);

    $logger = Log::channel('veil-test');
    $logger->getLogger()->pushHandler($handler);
    $logger->info('Signup a@b.com', ['pan' => 'ABCPE1234F']);

    expect($handler->getRecords()[0]->message)->toBe('Signup [EMAIL]')
        ->and($handler->getRecords()[0]->context)->toBe(['pan' => '[IN_PAN]']);
});

it('redacts API keys and passwords written to the log', function (): void {
    $key = Fake::secret('stripe');

    $record = (new MaskPersonalDataProcessor)(record(
        "Stripe failed with key {$key}",
        ['env' => 'DB_PASSWORD=S3cret!pass', 'dsn' => 'mysql://app:pa55word@localhost/app'],
    ));

    expect($record->message)->toBe('Stripe failed with key [SECRET]')
        ->and($record->context)->toBe(['env' => 'DB_PASSWORD=[SECRET]', 'dsn' => 'mysql://app:[SECRET]@localhost/app']);
});
