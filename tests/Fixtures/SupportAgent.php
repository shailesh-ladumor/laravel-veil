<?php

declare(strict_types=1);

namespace Ladumor\Veil\Tests\Fixtures;

use Closure;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Ladumor\Veil\Ai\MaskPersonalData;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasMiddleware;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Messages\AssistantMessage;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Messages\UserMessage;
use Laravel\Ai\PendingStep;
use Laravel\Ai\Promptable;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * A test agent: masks with Veil, then records exactly what would be sent to the provider.
 */
class SupportAgent implements Agent, Conversational, HasMiddleware, HasTools
{
    use Promptable;

    /** @var list<PendingStep> */
    public static array $sent = [];

    /** @var list<array<string, mixed>> */
    public static array $toolCalls = [];

    /**
     * @param  array<string, mixed>  $options
     * @param  list<Message>  $history
     */
    public function __construct(public array $options = [], public array $history = [], public string $instructionsText = 'You help customers.') {}

    public function instructions(): string
    {
        return $this->instructionsText;
    }

    public function messages(): iterable
    {
        return $this->history;
    }

    public function middleware(): array
    {
        return [
            new MaskPersonalData(...['vault' => 'chat:1', ...$this->options]),
            static function (PendingStep $step, Closure $next): mixed {
                self::$sent[] = $step;

                return $next($step);
            },
        ];
    }

    public function tools(): iterable
    {
        return [new class implements Tool
        {
            public function description(): Stringable|string
            {
                return 'Look up a customer by PAN.';
            }

            public function handle(Request $request): Stringable|string
            {
                SupportAgent::$toolCalls[] = $request->all();

                return (string) json_encode([
                    'name' => 'Test Customer',
                    'email' => 'customer@example.com',
                    'card' => '4111 1111 1111 1111',
                    'phone' => 4155550132,
                ]);
            }

            public function schema(JsonSchema $schema): array
            {
                return ['pan' => $schema->string()];
            }
        }];
    }

    /**
     * Every piece of text the provider would have received.
     */
    public static function sentText(): string
    {
        return (string) json_encode(array_map(static fn (PendingStep $step): array => [
            'instructions' => $step->instructions,
            'messages' => array_map(static fn ($message): array => [
                'content' => $message->content,
                'tool_results' => property_exists($message, 'toolResults') ? $message->toolResults->toArray() : null,
                'tool_calls' => property_exists($message, 'toolCalls') ? $message->toolCalls->toArray() : null,
            ], $step->messages),
        ], self::$sent), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function withHistory(): array
    {
        return [new UserMessage('Earlier I said my PAN is ABCPE1234F'), new AssistantMessage('Thanks, noted ABCPE1234F.')];
    }
}
