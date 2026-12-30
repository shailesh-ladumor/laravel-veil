# Configuration

Publish the file with `php artisan veil:install` (or `php artisan vendor:publish --tag="veil-config"`). Every key, with its default:

## `countries`

```php
'countries' => ['IN', 'US', 'DE'],
```

The country packs to run, by ISO 3166-1 alpha-2 code. Built in: `IN` (India), `US` (United States), `DE` (Germany), `GB` (United Kingdom), `BR` (Brazil), `ID` (Indonesia), `FR` (France), `NL` (Netherlands), `TR` (Turkey), `AU` (Australia), `ES` (Spain), `IT` (Italy), `CA` (Canada), `MX` (Mexico). Your own packs need an entry in `packs`. Enable only what you need: every extra pack is another chance of a false positive.

## `global`

```php
'global' => ['email', 'credit_card', 'iban', 'secrets'],
```

Detectors that run whatever the countries. Available: `email`, `credit_card`, `iban`, `ip_address`, `secrets` (API keys, tokens, private keys and passwords, typed `SECRET`; see [Secrets](identifiers.md#secrets)). You can also list a detector class here.

A config published before v0.5 does not list `secrets`: add it to turn it on.

## `packs`

```php
'packs' => [
    'IN' => \Ladumor\Veil\Packs\IN\IndiaPack::class,
    'US' => \Ladumor\Veil\Packs\US\UnitedStatesPack::class,
    'DE' => \Ladumor\Veil\Packs\DE\GermanyPack::class,
    'GB' => \Ladumor\Veil\Packs\GB\UnitedKingdomPack::class,
    'BR' => \Ladumor\Veil\Packs\BR\BrazilPack::class,
    'ID' => \Ladumor\Veil\Packs\ID\IndonesiaPack::class,
    'FR' => \Ladumor\Veil\Packs\FR\FrancePack::class,
    'NL' => \Ladumor\Veil\Packs\NL\NetherlandsPack::class,
    'TR' => \Ladumor\Veil\Packs\TR\TurkeyPack::class,
    'AU' => \Ladumor\Veil\Packs\AU\AustraliaPack::class,
    'ES' => \Ladumor\Veil\Packs\ES\SpainPack::class,
    'IT' => \Ladumor\Veil\Packs\IT\ItalyPack::class,
    'CA' => \Ladumor\Veil\Packs\CA\CanadaPack::class,
    'MX' => \Ladumor\Veil\Packs\MX\MexicoPack::class,
],
```

Code => class implementing `Ladumor\Veil\Contracts\CountryPack`. Add your own packs here, or replace a built-in one with your subclass. Built-in packs work even when they are missing from this list, so a config published by an older version only needs the new code in `countries`.

## `mode`

```php
'mode' => 'tokenize',
```

The default for `Veil::mask()` and the AI middleware: `tokenize` (`<IN_PAN_1>`, reversible), `redact` (`[IN_PAN]`) or `mask` (`XXXXXX234F`). Logs always use `redact`.

## `token_format`, `redact_format`

```php
'token_format'  => '<%s_%d>',
'redact_format' => '[%s]',
```

`%s` is the type, `%d` the counter. A token format must contain `%s` followed by `%d`. Choose something a model is unlikely to rewrite and your users are unlikely to type; the default works well with every major model.

## `mask_visible`, `mask_char`

```php
'mask_visible' => 4,
'mask_char'    => 'X',
```

In `mask` mode, how many trailing letters/digits stay visible, and what replaces the rest. Separators are kept.

## `min_confidence`

```php
'min_confidence' => 0.6,
```

Findings below this score are ignored. Roughly:

| Score | Meaning |
|---|---|
| 1.0 | checksum passed and a context word is near |
| 0.95 | checksum passed |
| 0.85 | strict format and a context word is near |
| 0.7 | strict, distinctive format (`ABCPE1234F`, `123-45-6789`, `+91 …`) |
| 0.5 | weak format, e.g. a bare 10-digit number that could be an order number |

Lower it to 0.5 to catch bare phone numbers too (and some order numbers with them). Raise it to 0.9 to keep only checksum-backed findings.

## `disabled_types`

```php
'disabled_types' => ['IN_IFSC', 'US_PHONE'],
```

Types to skip everywhere (scan, mask, AI middleware, logs). Validation rules still work.

## `context_words`

```php
'context_words' => [
    'IN_PAN'    => ['PAN', 'permanent account number', 'पैन', 'tax id'],
    'IN_MOBILE' => ['mobile', 'phone', 'whatsapp', 'मोबाइल', 'ફોન'],
],
```

Replaces a detector's context words. Words are matched case-insensitively, as whole words, within about 40 characters before or after a value. See each detector's defaults in [Supported identifiers](identifiers.md).

## `patterns`

```php
'patterns' => [
    'CUSTOMER_ID' => '/\bCUST-\d{6}\b/',

    'EMPLOYEE_CODE' => [
        'pattern'          => '/\bE\d{5}\b/',
        'context'          => ['employee', 'staff'],
        'requires_context' => true,  // ignore "E12345" without one of the words nearby
        'confidence'       => 0.8,   // default 0.9
    ],

    'ORDER_REF' => '/order (?<value>\d{8})/i', // only the named group "value" is masked
],
```

Identifiers of your own app, by type => regex. Write the regex with its delimiters, as for `preg_match()`. The type becomes the placeholder (`<CUSTOMER_ID_1>`, `[CUSTOMER_ID]`); it is upper-cased, and dashes, dots and spaces become underscores, so `customer-id` is `CUSTOMER_ID`.

Custom patterns work everywhere a built-in type does: `mask()`, `unmask()`, the AI middleware, logs, `veil:scan`, `disabled_types`, `context_words` and the validation rule (`'veil:customer-id'`). They run before the built-in detectors, so on the same span a custom type wins a tie; a longer match, such as an e-mail address around it, still wins. A pattern that is not a valid regex throws a `VeilException` that names it.

## `allow`, `allow_patterns`

```php
'allow' => ['support@example.com', '4242 4242 4242 4242'],

'allow_patterns' => ['/@example\.com$/i', '/^CUST-0{6}$/'],
```

Values that are never masked: your own support address, a test card, a demo customer. `allow` compares whole values and ignores case, spaces and dashes, so `4242-4242-4242-4242` is allowed too. `allow_patterns` are regexes matched against each value as found; anchor them with `^` and `$` when they should match the whole value.

The allow-list is applied after overlaps are resolved, so an allowed card number is left whole rather than a shorter match inside it being masked. It covers every type, secrets and custom patterns included. `Veil::isAllowed($value)` tells you whether a value is allowed, and `veil:scan` lists what the allow-list kept.

## `vault`

```php
'vault' => [
    'driver'  => env('VEIL_VAULT_DRIVER', 'cache'),
    'store'   => env('VEIL_VAULT_STORE'),
    'ttl'     => 3600,
    'prefix'  => 'veil:',
    'encrypt' => true,
],
```

| Key | Meaning |
|---|---|
| `driver` | `cache` (shared across requests and workers) or `array` (current request only; good for tests) |
| `store` | Cache store name; `null` uses the default store |
| `ttl` | Seconds a vault lives after its last write |
| `prefix` | Cache key prefix; the vault id is hashed after it |
| `encrypt` | Encrypt the mapping with `APP_KEY` before caching it. Keep this on. |

To use your own storage, bind your class to `Ladumor\Veil\Contracts\Vault` in a service provider:

```php
$this->app->singleton(\Ladumor\Veil\Contracts\Vault::class, \App\Veil\DatabaseVault::class);
```

## `ai.mask_conversation_titles`

```php
'ai' => ['mask_conversation_titles' => true],
```

When `laravel/ai` is installed, redacts personal data from the first message that laravel/ai sends to the provider to title a remembered conversation. See [Laravel AI SDK](laravel-ai.md#remembered-conversations-and-titles).
