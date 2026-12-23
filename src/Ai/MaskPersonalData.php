<?php

declare(strict_types=1);

namespace Ladumor\Veil\Ai;

use Closure;
use Generator;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Str;
use JsonSerializable;
use Ladumor\Veil\Streaming\StreamUnmasker;
use Ladumor\Veil\Veil;
use Laravel\Ai\Gateway\StepResponse;
use Laravel\Ai\Gateway\StepResult;
use Laravel\Ai\Messages\AssistantMessage;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Messages\MessageRole;
use Laravel\Ai\Messages\ToolResultMessage;
use Laravel\Ai\PendingStep;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Ai\Responses\Data\ToolResult;
use Laravel\Ai\Streaming\Events\StreamEvent;
use Laravel\Ai\Streaming\Events\TextDelta;
use Laravel\Ai\Streaming\Events\TextEnd;

/**
 * Laravel AI SDK agent middleware: masks personal data in what is sent to the
 * provider for each step. The stored conversation keeps the original messages.
 *
 *   public function middleware(): array
 *   {
 *       return [new MaskPersonalData(vault: "chat:{$this->conversationId}")];
 *   }
 *
 * Requires laravel/ai. This class is never loaded by the service provider.
 */
final class MaskPersonalData
{
    /**
     * @param  string  $vault  Vault id; use one per conversation so placeholders stay stable across turns.
     * @param  bool  $maskInstructions  Also mask the agent's instructions (system prompt).
     * @param  bool  $restoreResponse  Put real values back into the step's text and structured output, and into streamed text as it arrives.
     * @param  bool  $restoreToolArguments  Put real values back into tool call arguments, so tools receive them.
     * @param  string|null  $mode  tokenize (default) or redact; mask mode is accepted too.
     */
    public function __construct(
        private readonly string $vault,
        private readonly bool $maskInstructions = false,
        private readonly bool $restoreResponse = false,
        private readonly bool $restoreToolArguments = false,
        private readonly ?string $mode = null,
        private readonly ?Veil $veil = null,
    ) {}

    public function handle(PendingStep $step, Closure $next): mixed
    {
        $step = $step->withMessages(array_map($this->maskMessage(...), $step->messages));

        if ($this->maskInstructions && $step->instructions !== null && $step->instructions !== '') {
            $step = $step->withInstructions($this->maskText($step->instructions));
        }

        $result = $next($step);

        if (($this->restoreResponse || $this->restoreToolArguments) && $result instanceof StepResult) {
            $result->then($this->restore(...));

            if ($this->restoreResponse && $result->streamed()) {
                $result = new StepResult($this->restoreStream($result), $result->step, $result->context, $result->startedAt);
            }
        }

        return $result;
    }

    /**
     * Restore the text deltas of a streamed step as they arrive. A placeholder
     * split across deltas is held back until it is complete, and anything still
     * held is released before the text ends.
     *
     * @return Generator<int, StreamEvent, mixed, StepResponse|null>
     */
    private function restoreStream(StepResult $inner): Generator
    {
        /** @var array<string, StreamUnmasker> $unmaskers */
        $unmaskers = [];
        $last = null;

        foreach ($inner as $event) {
            if ($event instanceof TextDelta) {
                $unmasker = $unmaskers[$event->messageId] ??= $this->veil()->streamUnmasker($this->vault);
                $text = $unmasker->push($event->delta);
                $last = $event;

                if ($text !== '') {
                    $event = clone $event;
                    $event->delta = $text;

                    yield $event;
                }

                continue;
            }

            if ($event instanceof TextEnd && isset($unmaskers[$event->messageId])) {
                $rest = $unmaskers[$event->messageId]->flush();
                unset($unmaskers[$event->messageId]);

                if ($rest !== '') {
                    yield $this->delta($event->messageId, $rest, $event->timestamp, $event->invocationId);
                }
            }

            yield $event;
        }

        // A stream that ended without closing its text.
        foreach ($unmaskers as $messageId => $unmasker) {
            $rest = $unmasker->flush();

            if ($rest !== '') {
                yield $this->delta($messageId, $rest, $last->timestamp ?? time(), $last?->invocationId);
            }
        }

        return $inner->response();
    }

    private function delta(string $messageId, string $text, int $timestamp, ?string $invocationId): TextDelta
    {
        $delta = new TextDelta(strtolower((string) Str::uuid7()), $messageId, $text, $timestamp);
        $delta->invocationId = $invocationId;

        return $delta;
    }

    private function restore(StepResponse $response): void
    {
        if ($this->restoreResponse) {
            $response->text = $this->veil()->unmask($response->text, $this->vault);

            if ($response->structured !== null) {
                /** @var array<string, mixed> $structured */
                $structured = $this->mapStrings($response->structured, fn (string $value): string => $this->veil()->unmask($value, $this->vault));
                $response->structured = $structured;
            }
        }

        if ($this->restoreToolArguments) {
            foreach ($response->toolCalls as $toolCall) {
                /** @var array<string, mixed> $arguments */
                $arguments = $this->mapStrings($toolCall->arguments, fn (string $value): string => $this->veil()->unmask($value, $this->vault));
                $toolCall->arguments = $arguments;
            }
        }
    }

    private function maskMessage(Message $message): Message
    {
        $message = clone $message;

        if ($message instanceof ToolResultMessage) {
            $message->toolResults = $message->toolResults->map(function (ToolResult $result): ToolResult {
                $result = clone $result;
                $result->result = $this->maskValue($result->result);
                /** @var array<string, mixed> $arguments */
                $arguments = $this->maskValue($result->arguments);
                $result->arguments = $arguments;

                return $result;
            });
        }

        if ($message instanceof AssistantMessage) {
            $message->toolCalls = $message->toolCalls->map(function (ToolCall $call): ToolCall {
                $call = clone $call;
                /** @var array<string, mixed> $arguments */
                $arguments = $this->maskValue($call->arguments);
                $call->arguments = $arguments;

                return $call;
            });
        }

        if ($message->content !== null && $message->content !== '' && $message->role !== MessageRole::ToolResult) {
            $message->content = $this->maskText($message->content);
        }

        return $message;
    }

    private function maskValue(mixed $value): mixed
    {
        if (is_string($value)) {
            return $this->maskText($value);
        }

        if (is_int($value) || is_float($value)) {
            $masked = $this->maskText((string) $value);

            return $masked === (string) $value ? $value : $masked;
        }

        if ($value instanceof Arrayable) {
            $value = $value->toArray();
        } elseif ($value instanceof JsonSerializable) {
            $value = $value->jsonSerialize();
        }

        return is_array($value) ? $this->mapStrings($value, $this->maskText(...), maskNumbers: true) : $value;
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @param  Closure(string): string  $callback
     * @return array<array-key, mixed>
     */
    private function mapStrings(array $values, Closure $callback, bool $maskNumbers = false): array
    {
        foreach ($values as $key => $value) {
            $values[$key] = match (true) {
                is_string($value) => $callback($value),
                is_array($value) => $this->mapStrings($value, $callback, $maskNumbers),
                $maskNumbers => $this->maskValue($value),
                default => $value,
            };
        }

        return $values;
    }

    private function maskText(string $text): string
    {
        return $this->veil()->mask($text, $this->vault, $this->mode)->text;
    }

    private function veil(): Veil
    {
        return $this->veil ?? app(Veil::class);
    }
}
