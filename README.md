# Veil for Laravel

Keep personal data out of your AI prompts.

Veil finds national IDs, tax numbers, phone numbers, e-mail addresses, card numbers and IBANs in text **before it is sent to an AI provider**, replaces each value with a placeholder such as `<IN_PAN_1>`, keeps the mapping in a vault, and puts the real values back into the model's reply.

```
Input : "My PAN is ABCPE1234F and email is a@b.com"
To AI : "My PAN is <IN_PAN_1> and email is <EMAIL_1>"
Reply : "I noted <IN_PAN_1>."  →  restored  →  "I noted ABCPE1234F."
```

- **Country-agnostic.** The core knows no country. Each country is a pack you switch on in config; v0.1 ships India, the United States and Germany, and adding your own is one class.
- **Offline and deterministic.** Regex + checksum + context words. No network calls, no LLM calls, no ML model.
- **Built for the [Laravel AI SDK](https://github.com/laravel/ai).** One line of agent middleware masks every step, including tool results.
- Also: a Monolog processor for your logs and validation rules for every identifier.

> **Compliance note.** Veil *helps* you meet data-minimisation duties under laws such as the GDPR, India's DPDP Act, Brazil's LGPD and the CCPA. It does **not** by itself make an application compliant. Detection is pattern-based and will miss some data (for example names and street addresses) and can occasionally flag a harmless number. Treat it as one layer of defence, alongside contracts with your AI provider, access control, retention rules and a proper review of what you send.

## Requirements

- PHP 8.3+
- Laravel 12 or 13
- Optional: `laravel/ai` ^1.0 for the agent middleware

## Installation

```bash
composer require shailesh-ladumor/laravel-veil
```

```bash
php artisan vendor:publish --tag="veil-config"
```

Pick your countries in `config/veil.php`:

```php
'countries' => ['IN'],
```

## 30-second example

```php
use Veil\Facades\Veil;

$masked = Veil::mask('My PAN is ABCPE1234F and email is a@b.com', vault: 'chat:42');

$masked->text;     // "My PAN is <IN_PAN_1> and email is <EMAIL_1>"
$masked->findings; // list of Veil\Detection\Finding (type, value, start, end, confidence)

// ... send $masked->text to any AI provider ...

Veil::unmask('I noted <IN_PAN_1>.', vault: 'chat:42'); // "I noted ABCPE1234F."
```

Use one vault id per conversation (`chat:{id}`): the same value always gets the same placeholder within a vault, across turns, so the model can keep referring to `<IN_PAN_1>`.

### The rest of the API

```php
Veil::scan($text);                    // findings only, text unchanged
Veil::mask($text, mode: 'redact');    // "My PAN is [IN_PAN]"   (irreversible, no vault)
Veil::mask($text, mode: 'mask');      // "My PAN is XXXXXX234F" (irreversible, no vault)
Veil::forget('chat:42');              // clear a conversation's vault
Veil::extend('XX', MyPack::class);    // register and enable a pack at runtime
Veil::isValid('IN_PAN', $value);      // strict check of a single value
```

`unmask()` tolerates the small changes models make to placeholders (`<in_pan_1>`, `< IN_PAN_1 >`, `<IN PAN 1>`, `&lt;IN_PAN_1&gt;`, `\u003cIN_PAN_1\u003e`) and leaves placeholders it does not know untouched.

## Laravel AI SDK

Add the middleware to your agent:

```php
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasMiddleware;
use Laravel\Ai\Promptable;
use Veil\Ai\MaskPersonalData;

class SupportAgent implements Agent, HasMiddleware
{
    use Promptable;

    public function __construct(public string $conversationId) {}

    public function instructions(): string
    {
        return 'You help our customers.';
    }

    public function middleware(): array
    {
        return [
            new MaskPersonalData(vault: "chat:{$this->conversationId}", restoreResponse: true),
        ];
    }
}
```

On every step the middleware masks what is **sent** to the provider: user messages, conversation history (including earlier assistant replies) and **tool results**, which often carry database rows full of personal data. Your stored conversation keeps the original messages.

| Option | Default | What it does |
|---|---|---|
| `vault` | required | Vault id. Use one per conversation. |
| `restoreResponse` | `false` | Puts real values back into the reply text and structured output, so `$response->text` is ready to show. |
| `restoreToolArguments` | `false` | Puts real values back into tool call arguments, so your tools receive `ABCPE1234F` instead of `<IN_PAN_1>`. |
| `maskInstructions` | `false` | Also masks the agent's instructions (system prompt). |
| `mode` | config | `tokenize` (default) or `redact`. |

Without `restoreResponse`, restore the answer yourself:

```php
$response = (new SupportAgent($id))->prompt($message);

$text = Veil::unmask($response->text, vault: "chat:{$id}");
```

**Conversation titles.** When an agent remembers conversations, laravel/ai sends the first message to the provider to generate a title, outside your agent's middleware. Veil replaces that title agent with one that redacts personal data. Turn this off with `'ai' => ['mask_conversation_titles' => false]` (for example if your own tests fake `ConversationTitleAgent` directly).

**Streaming.** Masking works for streamed responses too, but the text deltas reach your client with placeholders in them; `restoreResponse` only fixes the final response. Unmask on the client side or after the stream ends (streaming unmask is on the roadmap).

## Logs

Add the tap to any channel in `config/logging.php`:

```php
'stack' => [
    'driver' => 'stack',
    'channels' => ['single'],
    'tap' => [\Veil\Logging\MaskPersonalData::class],
],
```

The message, context and extra are redacted (`[EMAIL]`, `[IN_PAN]`). Logs always use `redact` mode, never placeholders, so they never depend on a vault. You can also push `new \Veil\Logging\MaskPersonalDataProcessor()` onto any Monolog logger yourself (pass `'mask'` for partial masking).

## Validation rules

Every detector with a strict validator is also a validation rule:

```php
$request->validate([
    'pan'     => ['required', 'veil:in.pan'],
    'aadhaar' => ['required', 'veil:in.aadhaar'],
    'vat_id'  => ['nullable', 'veil:de.vat'],
    'iban'    => ['required', 'veil:iban'],
    'ssn'     => ['required', new \Veil\Rules\VeilRule('US_SSN')],
]);
```

Rules work for every pack, enabled or not, and don't need context words. Messages are translatable (`veil::validation`); English and German ship with the package.

## Configuration

```php
return [
    'countries' => ['IN', 'US', 'DE'],                // packs to enable
    'global'    => ['email', 'credit_card', 'iban'],  // always-on; also: ip_address
    'packs'     => [                                  // code => class; add your own
        'IN' => \Veil\Packs\IN\IndiaPack::class,
        'US' => \Veil\Packs\US\UnitedStatesPack::class,
        'DE' => \Veil\Packs\DE\GermanyPack::class,
    ],
    'mode'           => 'tokenize',   // tokenize | redact | mask
    'token_format'   => '<%s_%d>',    // type, counter
    'redact_format'  => '[%s]',
    'mask_visible'   => 4,            // trailing characters kept in mask mode
    'mask_char'      => 'X',
    'min_confidence' => 0.6,
    'disabled_types' => [],           // e.g. ['IN_MOBILE']
    'context_words'  => [],           // e.g. ['IN_PAN' => ['PAN', 'पैन']]
    'vault' => [
        'driver'  => 'cache',         // array | cache
        'store'   => null,            // cache store, null = default
        'ttl'     => 3600,            // seconds, renewed on every write
        'prefix'  => 'veil:',
        'encrypt' => true,            // encrypt the cached map with APP_KEY
    ],
    'ai' => ['mask_conversation_titles' => true],
];
```

## Supported identifiers

### Global

| Type | What | How it is checked |
|---|---|---|
| `EMAIL` | E-mail address | Pragmatic RFC 5322 pattern |
| `CREDIT_CARD` | Payment card number | 12–19 digits, Luhn, known IIN ranges (Visa, Mastercard, Amex, Discover, JCB, Diners, UnionPay, RuPay, Mir, Maestro) |
| `IBAN` | Bank account | Per-country length (SWIFT registry), ISO 7064 Mod 97-10 |
| `IP_ADDRESS` | IPv4 / IPv6 (off by default) | `filter_var` |

### India (`IN`)

| Type | What | How it is checked |
|---|---|---|
| `IN_AADHAAR` | Aadhaar | 12 digits, first 2–9, not a palindrome, Verhoeff |
| `IN_PAN` | PAN | `AAAAA9999A`, holder-type letter, digits ≠ 0000 |
| `IN_GSTIN` | GSTIN | State code, embedded PAN, `Z`, Luhn mod 36 |
| `IN_UPI` | UPI ID (VPA) | Known PSP handle, or a context word |
| `IN_IFSC` | IFSC | `AAAA0XXXXXX` (format; context raises confidence) |
| `IN_MOBILE` | Mobile number | Optional +91/0, 10 digits starting 6–9 |
| `IN_VOTER_ID` | Voter ID (EPIC) | `AAA9999999`, Luhn; context word required |

### United States (`US`)

| Type | What | How it is checked |
|---|---|---|
| `US_SSN` | Social Security number | Area ≠ 000/666/9xx, group ≠ 00, serial ≠ 0000, known sample numbers rejected; context required without dashes |
| `US_ITIN` | ITIN | 9xx, IRS group ranges 50–65, 70–88, 90–92, 94–99 |
| `US_EIN` | EIN | IRS prefix list; context word required |
| `US_PHONE` | Phone (NANP) | Optional +1, area code and exchange 2–9, not N11 |

### Germany (`DE`)

| Type | What | How it is checked |
|---|---|---|
| `DE_TAX_ID` | Steuerliche IdNr. | 11 digits, digit-repetition rule, ISO 7064 Mod 11,10 |
| `DE_VAT` | USt-IdNr. | `DE` + 9 digits, ISO 7064 Mod 11,10 |
| `DE_PHONE` | Phone | +49 / 0049 / 0 prefix, 6–11 digit national number |

Every checksum is ported from [python-stdnum](https://github.com/arthurdejong/python-stdnum) or the official specification; the source is cited above each validator.

## How it works

1. **Candidates.** Each detector runs a strict regular expression. Separators (spaces, dashes, dots) are allowed where people use them; the original span is kept.
2. **Validation.** The candidate is normalised and validated: check digits, prefix tables, length tables.
3. **Confidence.** A passed checksum scores 0.95 (1.0 with a context word nearby). A format-only match scores 0.5–0.7, raised to 0.85 when a context word such as "PAN", "SSN", "Steuer-ID" or "आधार" appears within ~40 characters. Some types require a context word. Findings below `min_confidence` (0.6) are dropped, so a bare 10-digit order number is not taken for a phone number.
4. **Overlaps.** The longer span wins, then the higher confidence: a GSTIN beats the PAN inside it.
5. **Replacement.** In `tokenize` mode each value gets a placeholder, stored in the vault (cache, encrypted by default). `unmask()` reverses it.

## Adding a country

Write a class implementing `Veil\Contracts\CountryPack`, add it to `packs` and its code to `countries`. No core change. See [CONTRIBUTING.md](CONTRIBUTING.md) for a step-by-step guide and a template.

## Limitations

- **Structured identifiers only.** Names, street addresses, dates of birth and free-form personal data are not detected in v0.1.
- **Text only.** Attachments, images and files sent to the model are not scanned.
- **Pattern-based.** Some values will be missed (unusual formatting, typos, lower-case PANs) and some harmless numbers may match. Tune with `min_confidence`, `disabled_types` and `context_words`.
- **Streaming.** Streamed text deltas contain placeholders; see above.
- **Concurrency.** The cache vault does a read-modify-write per new value. Two requests masking *new* values in the *same* conversation at the same instant can race; use one vault per conversation and the same value still maps to one placeholder.
- **Finding offsets** (`start`, `end`) are byte offsets into the UTF-8 string.

## Roadmap

- **v0.2:** Brazil (CPF, CNPJ, PIX), Indonesia (NIK, NPWP), United Kingdom (NINO, UTR, sort code).
- **v0.3:** France (NIR, SIREN/SIRET), Netherlands (BSN, KvK), Turkey (TC Kimlik, VKN), Australia (TFN, ABN, Medicare).
- **Later:** streaming unmask for placeholders split across chunks, optional names/addresses via a pluggable NER or LLM detector, a Laravel Pulse card, a Filament plugin.

## Testing

```bash
composer test
```

```bash
composer analyse
```

```bash
composer format
```

## Contributing and security

See [CONTRIBUTING.md](CONTRIBUTING.md) and [SECURITY.md](SECURITY.md). Never put real personal data in issues, tests or examples.

## License

MIT. See [LICENSE](LICENSE).
