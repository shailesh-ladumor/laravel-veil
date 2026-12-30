# Usage

Everything goes through the `Veil` facade (or inject `Ladumor\Veil\Veil`, it is a singleton).

```php
use Ladumor\Veil\Facades\Veil;
```

## Mask and unmask

```php
$masked = Veil::mask('My PAN is ABCPE1234F and email is a@b.com', vault: 'chat:42');

$masked->text;
// "My PAN is <IN_PAN_1> and email is <EMAIL_1>"

// Send $masked->text to the AI provider, get a reply back...
$reply = 'Thanks, I have updated the record for <IN_PAN_1>.';

Veil::unmask($reply, vault: 'chat:42');
// "Thanks, I have updated the record for ABCPE1234F."
```

### One vault per conversation

The `vault` id groups placeholders. Use one per conversation (or per document, ticket, …):

- the same value always gets the same placeholder in a vault, across calls and requests;
- a new value gets the next number for its type;
- vaults never see each other's values.

```php
Veil::mask('PAN ABCPE1234F', vault: 'chat:42')->text;            // "PAN <IN_PAN_1>"
Veil::mask('Again ABCPE1234F, and XYZPK9876Q', vault: 'chat:42')->text;
// "Again <IN_PAN_1>, and <IN_PAN_2>"

Veil::unmask('<IN_PAN_1>', vault: 'chat:99');                     // "<IN_PAN_1>" (other vault: untouched)
```

Leave `vault` out and Veil generates a random id; read it from the result:

```php
$masked = Veil::mask($text);
$masked->vaultId; // "veil:3f9c…"
```

### What `unmask()` tolerates

Models sometimes change a placeholder slightly. All of these are restored:

```
<IN_PAN_1>   <in_pan_1>   < IN_PAN_1 >   <IN PAN 1>   <IN-PAN-1>
&lt;IN_PAN_1&gt;   \u003cIN_PAN_1\u003e
```

Placeholders Veil does not know (a number that was never issued, another vault's value, an invented one) are left exactly as they are.

### Forget a vault

```php
Veil::forget('chat:42');
```

Do this when a conversation is deleted. For example, in your model:

```php
protected static function booted(): void
{
    static::deleted(fn (Conversation $conversation) => Veil::forget("chat:{$conversation->id}"));
}
```

Cached vaults also expire on their own after `vault.ttl` seconds without a write (default one hour).

## Modes

| Mode | Output | Reversible | Uses the vault |
|---|---|---|---|
| `tokenize` (default) | `<IN_PAN_1>` | yes, with `unmask()` | yes |
| `redact` | `[IN_PAN]` | no | no |
| `mask` | `XXXXXX234F` | no | no |

```php
$text = 'PAN ABCPE1234F, card 4111 1111 1111 1111';

Veil::mask($text)->text;                 // "PAN <IN_PAN_1>, card <CREDIT_CARD_1>"
Veil::mask($text, mode: 'redact')->text; // "PAN [IN_PAN], card [CREDIT_CARD]"
Veil::mask($text, mode: 'mask')->text;   // "PAN XXXXXX234F, card XXXX XXXX XXXX 1111"
```

`mask` keeps separators and the last `mask_visible` characters (default 4). Use `redact` or `mask` for anything you store or show and never need to reverse: analytics, exports, support screens. The default mode is set by `mode` in the config.

## Scan without changing anything

```php
$findings = Veil::scan('Call me on (415) 555-0132 or mail a@b.com');

foreach ($findings as $finding) {
    $finding->type;       // "US_PHONE", then "EMAIL"
    $finding->value;      // "(415) 555-0132", then "a@b.com"
    $finding->start;      // byte offset where it starts
    $finding->end;        // byte offset where it ends (exclusive)
    $finding->confidence; // 0.0 - 1.0
}
```

Use it to warn users, block a request, or log which *types* of data were seen (never the values):

```php
$types = array_unique(array_map(fn ($f) => $f->type, Veil::scan($request->input('message'))));

if (in_array('IN_AADHAAR', $types, true)) {
    return back()->withErrors(['message' => 'Please do not share your Aadhaar number in chat.']);
}
```

### From the terminal

`veil:scan` runs the same scan and shows the masked text. It uses a throwaway vault, so it never touches stored conversations.

```bash
php artisan veil:scan "My PAN is ABCPE1234F and email is a@b.com"
```

```
  Countries ........................................... IN, US, DE

+--------+------------+----------+------------+
| Type   | Value      | Position | Confidence |
+--------+------------+----------+------------+
| IN_PAN | ABCPE1234F | 10-20    | 0.85       |
| EMAIL  | a@b.com    | 34-41    | 0.95       |
+--------+------------+----------+------------+

  My PAN is <IN_PAN_1> and email is <EMAIL_1>
```

| Option | What it does |
|---|---|
| `--country=GB --country=BR` | Use these packs instead of the configured ones |
| `--min=0` | Show findings below `min_confidence` too |
| `--json` | Print the findings and the masked text as JSON |

Leave out the text to read it from standard input: `cat message.txt | php artisan veil:scan`.

## The mask result

`Veil::mask()` returns a `Ladumor\Veil\Detection\MaskResult`:

| Property / method | Contains |
|---|---|
| `text` | The masked text. The object also casts to string. |
| `findings` | `list<Finding>` with offsets into the **original** text. |
| `vaultId` | The vault used (`null` in `redact` / `mask` mode without a vault). |
| `mode` | The mode used. |
| `replacements` | Original value => what replaced it. |
| `hasFindings()` | Whether anything was found. |
| `types()` | The distinct types found, e.g. `['IN_PAN', 'EMAIL']`. |

```php
$masked = Veil::mask($text, vault: "chat:{$chat->id}");

if (! $masked->hasFindings()) {
    // nothing personal in it
}

logger()->info('Prompt masked', ['types' => $masked->types()]); // types only, never values
```

## Real-world examples

### A chat endpoint with any AI API

Veil works with any provider or HTTP client: mask before the call, unmask after.

```php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Ladumor\Veil\Facades\Veil;

class ChatController
{
    public function __invoke(Request $request, Conversation $conversation)
    {
        $vault = "chat:{$conversation->id}";

        $prompt = Veil::mask($request->string('message'), vault: $vault)->text;

        $reply = Http::withToken(config('services.ai.key'))
            ->post(config('services.ai.url'), [
                'messages' => [['role' => 'user', 'content' => $prompt]],
            ])
            ->json('reply');

        return ['reply' => Veil::unmask($reply, vault: $vault)];
    }
}
```

Keep conversation history in its original form and mask the whole history on every call: values already seen get the same placeholders as before.

```php
$messages = $conversation->messages->map(fn ($message) => [
    'role'    => $message->role,
    'content' => Veil::mask($message->content, vault: $vault)->text,
])->all();
```

### Streamed replies

A streamed reply arrives in chunks, and a placeholder can be split across them (`"<IN_"`, `"PAN_1>"`). `Veil::unmaskStream()` restores the chunks as they come and holds back only what could be the start of a placeholder:

```php
return response()->stream(function () use ($chunks, $vault) {
    // $chunks: any iterable of text chunks from your AI provider

    foreach (Veil::unmaskStream($chunks, vault: $vault) as $text) {
        echo $text;
        flush();
    }
});
```

For more control, push chunks yourself:

```php
$unmasker = Veil::streamUnmasker($vault);

foreach ($chunks as $chunk) {
    echo $unmasker->push($chunk);   // restored text that is safe to show now
}

echo $unmasker->flush();            // whatever was still held back
```

The vault is read once per stream. Using the Laravel AI SDK? Its middleware does this for you: see [Streaming](laravel-ai.md#streaming).

### A queued job

The default cache vault works across requests, workers and servers (as long as they share the cache store), so you can mask in a controller and unmask in a job:

```php
class SummariseTicket implements ShouldQueue
{
    public function __construct(public Ticket $ticket) {}

    public function handle(AiClient $ai): void
    {
        $vault = "ticket:{$this->ticket->id}";

        $summary = $ai->summarise(Veil::mask($this->ticket->body, vault: $vault)->text);

        $this->ticket->update(['summary' => Veil::unmask($summary, vault: $vault)]);
    }
}
```

### Redact before storing

```php
Feedback::create([
    'text' => Veil::mask($request->input('text'), mode: 'redact')->text,
]);
// "My card [CREDIT_CARD] was charged twice"
```

## Your own identifiers and an allow-list

```php
// config/veil.php
'patterns' => [
    'CUSTOMER_ID' => '/\bCUST-\d{6}\b/',
],

'allow' => ['support@example.com'],
```

```php
Veil::mask('CUST-482913 wrote from support@example.com', vault: 'chat:42')->text;
// "<CUSTOMER_ID_1> wrote from support@example.com"
```

See [`patterns`](configuration.md#patterns) and [`allow`](configuration.md#allow-allow_patterns) for context words, confidence and regex allow rules.

## Add a country at runtime

```php
// AppServiceProvider::boot()
Veil::extend('BR', \App\Veil\BrazilPack::class);
```

This registers the pack and enables it. See [CONTRIBUTING.md](../CONTRIBUTING.md#add-a-country-pack) for how to write one.

## Check a single value

```php
Veil::isValid('IN_PAN', 'ABCPE1234F'); // true
Veil::isValid('IN_PAN', 'ABCDE1234F'); // false (D is not a holder type)
```

For form input use the [validation rule](validation.md) instead.

## Testing your application

Use the in-memory vault in tests, so nothing touches your cache. In `phpunit.xml`:

```xml
<env name="VEIL_VAULT_DRIVER" value="array"/>
```

Then assert that what leaves your app is masked:

```php
Http::fake(['*' => Http::response(['reply' => 'Noted <IN_PAN_1>.'])]);

$this->postJson('/chat/1', ['message' => 'My PAN is ABCPE1234F'])
    ->assertJson(['reply' => 'Noted ABCPE1234F.']);

Http::assertSent(fn ($request) => ! str_contains($request->body(), 'ABCPE1234F'));
```

Use made-up values in your tests. See [Supported identifiers](identifiers.md) for valid fake examples.
