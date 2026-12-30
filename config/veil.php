<?php

declare(strict_types=1);
use Ladumor\Veil\Packs\AU\AustraliaPack;
use Ladumor\Veil\Packs\BR\BrazilPack;
use Ladumor\Veil\Packs\CA\CanadaPack;
use Ladumor\Veil\Packs\DE\GermanyPack;
use Ladumor\Veil\Packs\ES\SpainPack;
use Ladumor\Veil\Packs\FR\FrancePack;
use Ladumor\Veil\Packs\GB\UnitedKingdomPack;
use Ladumor\Veil\Packs\ID\IndonesiaPack;
use Ladumor\Veil\Packs\IN\IndiaPack;
use Ladumor\Veil\Packs\IT\ItalyPack;
use Ladumor\Veil\Packs\MX\MexicoPack;
use Ladumor\Veil\Packs\NL\NetherlandsPack;
use Ladumor\Veil\Packs\TR\TurkeyPack;
use Ladumor\Veil\Packs\US\UnitedStatesPack;

return [

    /*
    |--------------------------------------------------------------------------
    | Countries
    |--------------------------------------------------------------------------
    |
    | The country packs to enable, by ISO 3166-1 alpha-2 code.
    | Built in: IN (India), US (United States), DE (Germany),
    | GB (United Kingdom), BR (Brazil), ID (Indonesia), FR (France),
    | NL (Netherlands), TR (Turkey), AU (Australia), ES (Spain), IT (Italy),
    | CA (Canada), MX (Mexico).
    |
    */

    'countries' => ['IN', 'US', 'DE'],

    /*
    |--------------------------------------------------------------------------
    | Global detectors
    |--------------------------------------------------------------------------
    |
    | Detectors that run whatever countries are enabled.
    | Available: email, credit_card, iban, ip_address, secrets (API keys,
    | tokens, private keys and passwords, typed SECRET).
    |
    */

    'global' => ['email', 'credit_card', 'iban', 'secrets'],

    /*
    |--------------------------------------------------------------------------
    | Custom patterns
    |--------------------------------------------------------------------------
    |
    | Identifiers of your own app, by type => regex (delimiters included).
    | They are masked like any built-in type: <CUSTOMER_ID_1>. Use the array
    | form for context words, and a named group "value" to mask only part of
    | the match. Matches score 0.9 unless you set "confidence".
    |
    | 'CUSTOMER_ID' => '/\bCUST-\d{6}\b/',
    | 'EMPLOYEE_CODE' => [
    |     'pattern' => '/\bE\d{5}\b/',
    |     'context' => ['employee', 'staff'],
    |     'requires_context' => true,
    | ],
    |
    */

    'patterns' => [],

    /*
    |--------------------------------------------------------------------------
    | Allow-list
    |--------------------------------------------------------------------------
    |
    | Values that are never masked, such as your support address or a test
    | card. "allow" ignores case, spaces and dashes; "allow_patterns" are
    | regexes matched against the value as found.
    |
    | 'allow' => ['support@example.com', '4242 4242 4242 4242'],
    | 'allow_patterns' => ['/@example\.com$/i'],
    |
    */

    'allow' => [],

    'allow_patterns' => [],

    /*
    |--------------------------------------------------------------------------
    | Country packs
    |--------------------------------------------------------------------------
    |
    | Code => class implementing Ladumor\Veil\Contracts\CountryPack. Add your own
    | here. Built-in packs work even if they are missing from this list.
    |
    */

    'packs' => [
        'IN' => IndiaPack::class,
        'US' => UnitedStatesPack::class,
        'DE' => GermanyPack::class,
        'GB' => UnitedKingdomPack::class,
        'BR' => BrazilPack::class,
        'ID' => IndonesiaPack::class,
        'FR' => FrancePack::class,
        'NL' => NetherlandsPack::class,
        'TR' => TurkeyPack::class,
        'AU' => AustraliaPack::class,
        'ES' => SpainPack::class,
        'IT' => ItalyPack::class,
        'CA' => CanadaPack::class,
        'MX' => MexicoPack::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Mode
    |--------------------------------------------------------------------------
    |
    | tokenize: reversible placeholders such as <IN_PAN_1>, stored in the vault
    | redact:   irreversible labels such as [IN_PAN]
    | mask:     irreversible partial masking such as XXXXXXXX1234
    |
    */

    'mode' => 'tokenize',

    'token_format' => '<%s_%d>',

    'redact_format' => '[%s]',

    // Number of trailing characters kept visible in "mask" mode.
    'mask_visible' => 4,

    'mask_char' => 'X',

    /*
    |--------------------------------------------------------------------------
    | Confidence
    |--------------------------------------------------------------------------
    |
    | Findings below this confidence (0-1) are ignored.
    |
    */

    'min_confidence' => 0.6,

    // Types to skip entirely, e.g. ['IN_MOBILE', 'US_PHONE'].
    'disabled_types' => [],

    /*
    |--------------------------------------------------------------------------
    | Context words
    |--------------------------------------------------------------------------
    |
    | Override the context words of a detector, by type. Words are matched
    | case-insensitively within ~40 characters of a candidate value.
    | Example: 'IN_PAN' => ['PAN', 'permanent account number', 'पैन'],
    |
    */

    'context_words' => [],

    /*
    |--------------------------------------------------------------------------
    | Vault
    |--------------------------------------------------------------------------
    |
    | Where tokenize mode keeps the placeholder => value mapping.
    | driver:  array (per request) | cache (any Laravel cache store)
    | encrypt: encrypt the cached map with the application key
    |
    */

    'vault' => [
        'driver' => env('VEIL_VAULT_DRIVER', 'cache'),
        'store' => env('VEIL_VAULT_STORE'),
        'ttl' => 3600,
        'prefix' => 'veil:',
        'encrypt' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Laravel AI SDK
    |--------------------------------------------------------------------------
    |
    | laravel/ai sends the first message of a remembered conversation to the
    | provider to generate its title, outside your agent's middleware. When
    | true (and laravel/ai is installed), Veil redacts personal data in it.
    |
    */

    'ai' => [
        'mask_conversation_titles' => true,
    ],

];
