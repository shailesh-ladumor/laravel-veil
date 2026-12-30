# Logging

Personal data ends up in logs through exception messages, request dumps and `Log::info()` context. Veil's Monolog processor redacts it before it is written.

## Add the tap to a channel

```php
// config/logging.php
'channels' => [
    'stack' => [
        'driver' => 'stack',
        'channels' => explode(',', env('LOG_STACK', 'single')),
        'ignore_exceptions' => false,
    ],

    'single' => [
        'driver' => 'single',
        'path' => storage_path('logs/laravel.log'),
        'level' => env('LOG_LEVEL', 'debug'),
        'tap' => [\Ladumor\Veil\Logging\MaskPersonalData::class],
    ],

    'daily' => [
        'driver' => 'daily',
        'path' => storage_path('logs/laravel.log'),
        'tap' => [\Ladumor\Veil\Logging\MaskPersonalData::class],
    ],
],
```

Add the tap to each channel that writes somewhere (`single`, `daily`, `slack`, …).

```php
Log::info('Signup from a@b.com', ['pan' => 'ABCPE1234F', 'plan' => 'pro']);
```

```
[2026-12-21 10:00:00] local.INFO: Signup from [EMAIL] {"pan":"[IN_PAN]","plan":"pro"}
```

## What is processed

- the log message
- the context and `extra` arrays, recursively (up to 8 levels deep)
- numbers in context (a card number logged as an integer is still redacted)
- objects that can be cast to string

With `secrets` in `global` (the default), API keys, tokens and passwords are redacted as well: `DB_PASSWORD=[SECRET]`, `mysql://app:[SECRET]@db/app`. Your [custom patterns](configuration.md#patterns) and [allow-list](configuration.md#allow-allow_patterns) apply too.

Left untouched: exceptions (Laravel needs the `exception` object in context) and other objects. If exception messages may contain personal data, mask them where you throw them.

## Always irreversible

Logs always use `redact` mode (`[EMAIL]`) whatever `veil.mode` says, so a log line never depends on a vault that will expire. For partial masking instead:

```php
use Ladumor\Veil\Logging\MaskPersonalDataProcessor;

Log::channel('single')->getLogger()->pushProcessor(new MaskPersonalDataProcessor('mask'));
// "Signup from X@b.com {"pan":"XXXXXX234F"}"
```

## Without a tap

The processor is a plain Monolog processor, so you can push it onto any Monolog logger:

```php
$monolog->pushProcessor(new \Ladumor\Veil\Logging\MaskPersonalDataProcessor());
```
