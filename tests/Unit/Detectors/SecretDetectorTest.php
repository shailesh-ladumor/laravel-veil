<?php

declare(strict_types=1);

use Ladumor\Veil\Detection\Finding;
use Ladumor\Veil\Detectors\Global\SecretDetector;
use Ladumor\Veil\Tests\Support\Fake;

/**
 * @return list<string>
 */
function secrets(string $text): array
{
    return array_map(static fn (Finding $finding): string => $finding->value, detect(new SecretDetector, $text));
}

$keys = [
    'anthropic', 'openai', 'openai_legacy', 'stripe', 'stripe_restricted', 'stripe_webhook',
    'aws_access_key_id', 'github', 'github_fine_grained', 'gitlab', 'slack', 'slack_webhook',
    'google', 'hugging_face', 'groq', 'xai', 'sendgrid', 'npm', 'shopify', 'laravel_app_key',
    'jwt', 'private_key',
];

it('finds keys and tokens with a published format', function (string $kind): void {
    $key = Fake::secret($kind);

    expect(secrets("Here is my key {$key} please fix the call."))->toBe([$key])
        ->and(secrets($key))->toBe([$key])
        ->and(secrets("\"{$key}\","))->toBe([$key])
        ->and((new SecretDetector)->isValid($key))->toBeTrue()
        ->and(found("key: {$key}"))->toBe(['SECRET' => [$key]]);
})->with($keys);

it('scores format matches 0.95 and private keys 1.0', function (): void {
    [$github] = detect(new SecretDetector, Fake::secret('github'));
    [$pem] = detect(new SecretDetector, Fake::secret('private_key'));

    expect($github->confidence)->toBe(0.95)
        ->and($pem->confidence)->toBe(1.0);
});

it('masks only the value of a labelled secret', function (string $text, string $value): void {
    expect(secrets($text))->toBe([$value])
        ->and((new SecretDetector)->isValid($value))->toBeFalse();
})->with([
    '.env' => ['DB_PASSWORD=S3cret!pass', 'S3cret!pass'],
    '.env quoted' => ['MAIL_PASSWORD="hunter2-hunter2"', 'hunter2-hunter2'],
    'json' => ['{"api_key": "a1b2c3d4e5f6g7h8"}', 'a1b2c3d4e5f6g7h8'],
    'yaml' => ['client_secret: 9f8e7d6c5b4a3210', '9f8e7d6c5b4a3210'],
    'query string' => ['/callback?access_token=Zx81mQp0vT55&state=1', 'Zx81mQp0vT55'],
    'lowercase key' => ['password = Tr0ub4dor&3', 'Tr0ub4dor'],
    'url password' => ['DATABASE_URL=postgres://app:pa55word@localhost/app', 'pa55word'],
    'bearer' => ['Authorization: Bearer abcDEF123456ghiJKL789012mno', 'abcDEF123456ghiJKL789012mno'],
]);

it('finds an AWS secret access key only next to its label', function (): void {
    $secret = Fake::secret('aws_secret_access_key');

    expect(secrets("aws_secret_access_key = {$secret}"))->toBe([$secret])
        ->and(secrets("AWS_SECRET_ACCESS_KEY: \"{$secret}\""))->toBe([$secret])
        ->and(secrets("checksum {$secret}"))->toBe([]);
});

it('takes each span once, the most specific format first', function (): void {
    $anthropic = Fake::secret('anthropic');
    $jwt = Fake::secret('jwt');

    expect(detect(new SecretDetector, "ANTHROPIC_API_KEY={$anthropic}"))->toHaveCount(1)
        ->and(secrets("ANTHROPIC_API_KEY={$anthropic}"))->toBe([$anthropic])
        ->and(secrets("Authorization: Bearer {$jwt}"))->toBe([$jwt]);
});

it('leaves ordinary text alone', function (string $text): void {
    expect(secrets($text))->toBe([]);
})->with([
    'prose about passwords' => ['Click "forgot password" to get a reset link. Password: forgotten?'],
    'token counts' => ['The reply used tokens: 1,024 and the limit is 4096.'],
    'sk words' => ['We use sk-learn and the sk-ant-hill demo.'],
    'short values' => ['password=abc12 token=xyz'],
    'env references' => ['DB_PASSWORD=${DB_PASSWORD} API_KEY=<SECRET_1> TOKEN={{ token }}'],
    'bearer scheme' => ['Use Bearer authentication for the API.'],
    'url without password' => ['https://user@example.com/path and https://example.com:8080/'],
    'base64 data' => ['data:image/png;base64,iVBORw0KGgo='],
    'begin public key' => ['-----BEGIN PUBLIC KEY----- abc -----END PUBLIC KEY-----'],
]);

it('rejects values that only look like keys', function (string $value): void {
    expect((new SecretDetector)->isValid($value))->toBeFalse();
})->with([
    'empty' => [''],
    'prefix only' => ['sk-'],
    'too short' => ['gh'.'p_abc'],
    'labelled' => ['DB_PASSWORD=S3cret!pass'],
]);

it('is available as the veil:secret validation rule', function (): void {
    $key = Fake::secret('github');

    expect(validator(['key' => $key], ['key' => 'veil:secret'])->passes())->toBeTrue()
        ->and(validator(['key' => 'hunter2'], ['key' => 'veil:secret'])->passes())->toBeFalse();
});
