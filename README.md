<p align="center">
  <img src="art/banner.svg" alt="Veil for Laravel: keep personal data out of your AI prompts" width="640">
</p>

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
- **Also:** a log processor and validation rules for every identifier.

> **Compliance note.** Veil *helps* you meet data-minimisation duties under laws such as the GDPR, India's DPDP Act, Brazil's LGPD and the CCPA. It does **not** by itself make an application compliant. Detection is pattern-based: it will miss some data (names and street addresses, for example) and can occasionally flag a harmless number. Treat it as one layer of defence, alongside contracts with your AI provider, access control, retention rules and a review of what you send.

## Documentation

| | |
|---|---|
| [Installation](docs/installation.md) | Requirements, install, config, checking it works |
| [Usage](docs/usage.md) | mask / unmask / scan, modes, vaults, real-world examples, testing |
| [Laravel AI SDK](docs/laravel-ai.md) | Agent middleware, tools, history, streaming, testing agents |
| [Logging](docs/logging.md) | Redact personal data from logs |
| [Validation](docs/validation.md) | `veil:in.pan`-style rules |
| [Configuration](docs/configuration.md) | Every config key |
| [Supported identifiers](docs/identifiers.md) | Formats, checks, scores, context words, test values |
| [Tuning and troubleshooting](docs/troubleshooting.md) | Why something was (not) masked |
| [Adding a country](CONTRIBUTING.md#add-a-country-pack) | Write your own country pack |

## Installation

Requires PHP 8.3+ and Laravel 12 or 13.

```bash
composer require ladumor/laravel-veil
```

```bash
php artisan vendor:publish --tag="veil-config"
```

Enable the countries whose data you handle in `config/veil.php`:

```php
'countries' => ['IN'],
```

E-mail addresses, card numbers and IBANs are always detected. The placeholder mapping is kept in your default cache store, encrypted with `APP_KEY`, for an hour after the last write. More in [Installation](docs/installation.md).

## Usage

### Mask before sending, unmask the reply

```php
use Ladumor\Veil\Facades\Veil;

$masked = Veil::mask('My PAN is ABCPE1234F and email is a@b.com', vault: 'chat:42');

$masked->text;    // "My PAN is <IN_PAN_1> and email is <EMAIL_1>"
$masked->types(); // ["IN_PAN", "EMAIL"]

// ... send $masked->text to any AI provider ...

Veil::unmask('I noted <IN_PAN_1>.', vault: 'chat:42'); // "I noted ABCPE1234F."
```

Use one vault id per conversation: the same value always gets the same placeholder in that vault, across turns and requests. `unmask()` also restores placeholders the model reformatted (`<in_pan_1>`, `< IN_PAN_1 >`, `&lt;IN_PAN_1&gt;`, …) and leaves unknown ones untouched.

### With any AI API

```php
public function __invoke(Request $request, Conversation $conversation)
{
    $vault = "chat:{$conversation->id}";

    $reply = Http::withToken(config('services.ai.key'))
        ->post(config('services.ai.url'), [
            'messages' => [[
                'role' => 'user',
                'content' => Veil::mask($request->string('message'), vault: $vault)->text,
            ]],
        ])
        ->json('reply');

    return ['reply' => Veil::unmask($reply, vault: $vault)];
}
```

### With the Laravel AI SDK

```php
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasMiddleware;
use Laravel\Ai\Promptable;
use Ladumor\Veil\Ai\MaskPersonalData;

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

```php
$response = (new SupportAgent($conversation->id))
    ->prompt('Change the email for PAN ABCPE1234F to new@example.com');

// The provider received: "Change the email for PAN <IN_PAN_1> to <EMAIL_1>"
$response->text; // "Updated the account for ABCPE1234F."
```

The middleware masks user messages, conversation history and **tool results** on every step. Options for giving tools real values, masking instructions, streaming and testing: [Laravel AI SDK](docs/laravel-ai.md).

### Redact, mask, scan

```php
$text = 'PAN ABCPE1234F, card 4111 1111 1111 1111';

Veil::mask($text, mode: 'redact')->text; // "PAN [IN_PAN], card [CREDIT_CARD]"   (irreversible)
Veil::mask($text, mode: 'mask')->text;   // "PAN XXXXXX234F, card XXXX XXXX XXXX 1111"

Veil::scan($text);                        // list of findings: type, value, offsets, confidence
Veil::forget('chat:42');                  // clear a conversation's vault
Veil::extend('BR', BrazilPack::class);    // add a country at runtime
```

### Logs

```php
// config/logging.php, on each channel
'tap' => [\Ladumor\Veil\Logging\MaskPersonalData::class],
```

```
local.INFO: Signup from [EMAIL] {"pan":"[IN_PAN]","plan":"pro"}
```

### Validation

```php
$request->validate([
    'pan'    => ['required', 'veil:in.pan'],
    'gstin'  => ['nullable', 'veil:in.gstin'],
    'vat_id' => ['nullable', 'veil:de.vat'],
    'iban'   => ['required', 'veil:iban'],
]);
// "The pan field must be a valid PAN."
```

## Supported identifiers

| Scope | Types |
|---|---|
| Global | `EMAIL`, `CREDIT_CARD`, `IBAN`, `IP_ADDRESS` (off by default) |
| India `IN` | `IN_AADHAAR`, `IN_PAN`, `IN_GSTIN`, `IN_UPI`, `IN_IFSC`, `IN_MOBILE`, `IN_VOTER_ID` |
| United States `US` | `US_SSN`, `US_ITIN`, `US_EIN`, `US_PHONE` |
| Germany `DE` | `DE_TAX_ID`, `DE_VAT`, `DE_PHONE` |

Formats, check digits, confidence scores and context words for each: [Supported identifiers](docs/identifiers.md). Every checksum is ported from [python-stdnum](https://github.com/arthurdejong/python-stdnum) or the official specification, with the source cited in the code.

## How it works

1. **Candidates.** Each detector runs a strict regular expression, allowing the separators people really use.
2. **Validation.** Candidates are normalised and checked: check digits, prefix tables, length tables.
3. **Confidence.** A passed checksum scores 0.95 (1.0 with a context word such as "PAN", "SSN", "Steuer-ID" or "आधार" nearby). A format-only match scores 0.5–0.7, or 0.85 with a context word. Some types require a context word. Findings below `min_confidence` (0.6) are dropped, so a bare 10-digit order number is not taken for a phone number.
4. **Overlaps.** The longer span wins, then the higher score: a GSTIN beats the PAN inside it.
5. **Replacement.** In `tokenize` mode each value gets a placeholder, stored in the vault; `unmask()` reverses it.

## Limitations

- **Structured identifiers only.** Names, street addresses, dates of birth and free-form personal data are not detected in v0.1.
- **Text only.** Attachments, images and files sent to a model are not scanned.
- **Pattern-based.** Unusual formatting (a lower-case PAN, mixed separators) is missed, and a harmless number can match. Tune with `min_confidence`, `disabled_types` and `context_words`; see [troubleshooting](docs/troubleshooting.md).
- **Streaming.** Streamed text deltas contain placeholders; only the final response can be restored.
- **Concurrency.** The cache vault does a read-modify-write per new value. Two requests adding *new* values to the *same* vault at the same instant can race.
- **Offsets.** `Finding::$start` and `$end` are byte offsets into the UTF-8 string.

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
