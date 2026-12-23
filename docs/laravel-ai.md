# Laravel AI SDK

Veil ships agent middleware for the official [Laravel AI SDK](https://github.com/laravel/ai) (`laravel/ai` ^1.0). It masks what is sent to the provider on **every step** of an agent run: the prompt, the conversation history and the results of tool calls.

```bash
composer require laravel/ai
```

## Add the middleware

```php
namespace App\Ai\Agents;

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
// The model answered:    "Updated the account for <IN_PAN_1>."

$response->text; // "Updated the account for ABCPE1234F."
```

## What gets masked

On each step, in what is sent to the provider (never in what your app stores):

| Part of the request | Masked |
|---|---|
| User messages | yes |
| Conversation history (`messages()` or a remembered conversation) | yes, user **and** assistant messages |
| Tool results | yes: strings, arrays and numbers, recursively |
| Tool call arguments in the history | yes |
| Instructions (system prompt) | only with `maskInstructions: true` |
| Attachments (images, files, documents) | **no**: only text is scanned |

Because every step uses the same vault, a value keeps the same placeholder for the whole conversation, across turns.

## Options

```php
new MaskPersonalData(
    vault: "chat:{$this->conversationId}", // required: one per conversation
    restoreResponse: true,                  // put real values back into the reply
    restoreToolArguments: true,             // give tools real values
    maskInstructions: false,                // also mask the system prompt
    mode: null,                             // null = config; or 'tokenize' / 'redact'
);
```

### `restoreResponse`

Puts real values back into the reply text and structured output before your app sees them, so `$response->text` is ready to show. Streamed replies are restored while they stream: see [Streaming](#streaming).

Without it, the reply keeps its placeholders and you restore it yourself, for example only when showing it:

```php
$response = (new SupportAgent($id))->prompt($message);

$text = Veil::unmask($response->text, vault: "chat:{$id}");
```

### `restoreToolArguments`

When the model calls a tool, it can only pass the placeholders it has seen:

```php
// the model calls: lookupCustomer(pan: "<IN_PAN_1>")
```

With `restoreToolArguments: true`, your tool receives `ABCPE1234F` and can query the database. The tool's result is masked again before it goes back to the model, and so is the call in the conversation history.

Without it, tools receive placeholders. Use `Veil::unmask()` inside the tool if only some tools need real values.

### `maskInstructions`

Turn it on when your instructions contain personal data, for example a support agent that is told the customer's e-mail address.

```php
public function instructions(): string
{
    return "You are helping {$this->customer->email}.";
}
```

### `mode: 'redact'`

Sends `[IN_PAN]` instead of `<IN_PAN_1>`. Nothing is stored in the vault, and nothing can be restored. Useful for one-off classification or summarisation where the model never needs to refer back to a value.

## Tools that return database rows

Tool results are often where most personal data is. Nothing extra is needed: whatever the tool returns is masked before the model sees it.

```php
class LookupCustomer implements Tool
{
    public function description(): string
    {
        return 'Find a customer by PAN.';
    }

    public function handle(Request $request): string
    {
        $customer = Customer::where('pan', $request['pan'])->firstOrFail();

        // The model receives: {"name":"…","email":"<EMAIL_1>","phone":"<US_PHONE_1>", …}
        return $customer->toJson();
    }

    public function schema(JsonSchema $schema): array
    {
        return ['pan' => $schema->string()->required()];
    }
}
```

Names and street addresses are **not** detected in v0.1. If a tool returns them and the model does not need them, leave them out of the tool's result.

## Remembered conversations and titles

Agents that use `RemembersConversations` store the **original** messages and the final reply (restored, if you use `restoreResponse`). On the next turn the history is masked again with the same vault, so placeholders stay stable.

laravel/ai generates a title for a new remembered conversation by sending the first message to the provider through its own `ConversationTitleAgent`, which does not run your agent's middleware. Veil replaces that agent with one that redacts personal data, so the title request is covered too. To turn this off:

```php
// config/veil.php
'ai' => ['mask_conversation_titles' => false],
```

You may need that if your own tests call `ConversationTitleAgent::fake()` directly.

## Streaming

With `restoreResponse: true`, streamed replies are restored too, while they stream. The browser receives real values, never placeholders:

```php
Route::post('/chat/{conversation}', function (Request $request, Conversation $conversation) {
    return (new SupportAgent($conversation->id))
        ->stream($request->string('message'))
        ->usingVercelDataProtocol();
});
```

Text deltas pass through as they arrive. When a delta could be the start of a placeholder (`<IN_`), Veil holds back just that part until the next delta shows what it is, then releases the real value. A placeholder split over several deltas, reformatted by the model (`< in pan 1 >`) or HTML-escaped (`&lt;IN_PAN_1&gt;`) is still restored, and anything held back is released before the text ends. Plain text is never delayed.

The final `$stream->text` and the remembered conversation get the restored text as well.

Without `restoreResponse`, deltas keep their placeholders and you can restore them yourself with [`Veil::unmaskStream()`](usage.md#streamed-replies).

## Middleware order

Put `MaskPersonalData` **first** in `middleware()`, so every other middleware (and the provider) sees masked messages:

```php
public function middleware(): array
{
    return [
        new MaskPersonalData(vault: "chat:{$this->conversationId}"),
        new YourLoggingMiddleware,
    ];
}
```

## Testing your agent

Use `Agent::fake()` from laravel/ai. The closure receives the prompt exactly as the provider would, so you can assert that no raw value leaks:

```php
use App\Ai\Agents\SupportAgent;

it('never sends the PAN to the provider', function () {
    config(['veil.vault.driver' => 'array']);

    $sent = null;

    SupportAgent::fake(function (string $prompt) use (&$sent) {
        $sent = $prompt;

        return 'Updated the account for <IN_PAN_1>.';
    });

    $response = (new SupportAgent('1'))->prompt('PAN ABCPE1234F');

    expect($sent)->toBe('PAN <IN_PAN_1>')
        ->and($response->text)->toBe('Updated the account for ABCPE1234F.');
});
```

`SupportAgent::assertPrompted('PAN ABCPE1234F')` still sees the original prompt: the middleware only changes what is sent to the provider.
