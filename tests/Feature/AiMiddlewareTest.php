<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Ladumor\Veil\Ai\MaskedConversationTitleAgent;
use Ladumor\Veil\Ai\MaskPersonalData;
use Ladumor\Veil\Facades\Veil;
use Ladumor\Veil\Tests\Fixtures\SupportAgent;
use Ladumor\Veil\VeilServiceProvider;
use Laravel\Ai\Agents\ConversationTitleAgent;
use Laravel\Ai\Gateway\StepResponse;
use Laravel\Ai\Gateway\StepResult;
use Laravel\Ai\PendingStep;
use Laravel\Ai\Responses\Data\FinishReason;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\TextUsage;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Ai\Streaming\Events\TextDelta;
use Laravel\Ai\Tools\ToolNameResolver;

beforeEach(function (): void {
    SupportAgent::$sent = [];
    SupportAgent::$toolCalls = [];
});

it('never sends raw values to the provider', function (): void {
    $received = [];
    SupportAgent::fake(function (string $prompt) use (&$received): string {
        $received[] = $prompt;

        return 'Noted <IN_PAN_1>.';
    });

    $response = (new SupportAgent)->prompt('My PAN is ABCPE1234F and email is a@b.com');

    expect($received)->toBe(['My PAN is <IN_PAN_1> and email is <EMAIL_1>'])
        ->and(SupportAgent::sentText())->not->toContain('ABCPE1234F')->not->toContain('a@b.com')
        ->and($response->text)->toBe('Noted <IN_PAN_1>.')
        ->and(Veil::unmask($response->text, vault: 'chat:1'))->toBe('Noted ABCPE1234F.');
});

it('keeps the original prompt for the application', function (): void {
    SupportAgent::fake(['ok']);

    (new SupportAgent)->prompt('PAN ABCPE1234F');

    SupportAgent::assertPrompted('PAN ABCPE1234F');
});

it('restores the response text when asked', function (): void {
    SupportAgent::fake(['I noted < in_pan_1 > and <EMAIL_9>.']);

    $response = (new SupportAgent(['restoreResponse' => true]))->prompt('PAN ABCPE1234F');

    expect($response->text)->toBe('I noted ABCPE1234F and <EMAIL_9>.');
});

it('masks conversation history, including assistant replies', function (): void {
    SupportAgent::fake(['ok']);

    (new SupportAgent(history: SupportAgent::withHistory()))->prompt('And my email is a@b.com');

    $messages = SupportAgent::$sent[0]->messages;

    expect($messages[0]->content)->toBe('Earlier I said my PAN is <IN_PAN_1>')
        ->and($messages[1]->content)->toBe('Thanks, noted <IN_PAN_1>.')
        ->and($messages[2]->content)->toBe('And my email is <EMAIL_1>');
});

it('masks tool results and tool call arguments, and can hand real values to tools', function (bool $restoreToolArguments): void {
    SupportAgent::fake([
        new ToolCall('call_1', toolName(), ['pan' => '<IN_PAN_1>']),
        'Found the customer.',
    ]);

    (new SupportAgent(['restoreToolArguments' => $restoreToolArguments, 'restoreResponse' => true]))->prompt('Look up PAN ABCPE1234F');

    expect(SupportAgent::$toolCalls)->toBe([['pan' => $restoreToolArguments ? 'ABCPE1234F' : '<IN_PAN_1>']])
        ->and(count(SupportAgent::$sent))->toBe(2);

    $sent = SupportAgent::sentText();

    expect($sent)->not->toContain('ABCPE1234F')
        ->not->toContain('customer@example.com')
        ->not->toContain('4111 1111 1111 1111')
        ->not->toContain('4155550132')
        ->toContain('<EMAIL_1>')
        ->toContain('<CREDIT_CARD_1>');
})->with(['tools get placeholders' => false, 'tools get real values' => true]);

it('can mask the instructions too', function (): void {
    SupportAgent::fake(['ok']);

    (new SupportAgent(['maskInstructions' => true], instructionsText: 'Escalate to ops@example.com.'))->prompt('hi');
    (new SupportAgent(instructionsText: 'Escalate to ops@example.com.'))->prompt('hi');

    expect(SupportAgent::$sent[0]->instructions)->toBe('Escalate to <EMAIL_1>.')
        ->and(SupportAgent::$sent[1]->instructions)->toBe('Escalate to ops@example.com.');
});

it('can redact instead of tokenize', function (): void {
    SupportAgent::fake(['ok']);

    (new SupportAgent(['mode' => 'redact']))->prompt('PAN ABCPE1234F');

    expect(SupportAgent::$sent[0]->messages[0]->content)->toBe('PAN [IN_PAN]');
});

it('restores structured output values', function (): void {
    $middleware = new MaskPersonalData(vault: 'chat:s', restoreResponse: true);
    Veil::mask('PAN ABCPE1234F', vault: 'chat:s');

    $response = new StepResponse(
        '<IN_PAN_1>', [], FinishReason::Stop, new TextUsage,
        new Meta('fake', 'fake'), ['customer' => ['pan' => '<IN_PAN_1>', 'age' => 30]],
    );

    $step = new PendingStep(0, true, 'fake', 'fake', null, [], [], null, null);
    $result = $middleware->handle($step, fn () => new StepResult($response));
    $result->response();

    expect($response->text)->toBe('ABCPE1234F')
        ->and($response->structured)->toBe(['customer' => ['pan' => 'ABCPE1234F', 'age' => 30]]);
});

it('replaces the conversation title agent with a redacting one', function (): void {
    expect(app(ConversationTitleAgent::class))->toBeInstanceOf(MaskedConversationTitleAgent::class);

    $received = [];
    MaskedConversationTitleAgent::fake(function (string $prompt) use (&$received): string {
        $received[] = $prompt;

        return 'Title';
    });

    app(ConversationTitleAgent::class)->prompt('My PAN is ABCPE1234F');

    expect($received)->toBe(['My PAN is [IN_PAN]']);
});

it('can leave the conversation title agent alone', function (): void {
    config()->set('veil.ai.mask_conversation_titles', false);
    app()->offsetUnset(ConversationTitleAgent::class);
    (new VeilServiceProvider(app()))->register();

    expect(app(ConversationTitleAgent::class))->not->toBeInstanceOf(MaskedConversationTitleAgent::class);
});

function toolName(): string
{
    $tool = iterator_to_array((new SupportAgent)->tools())[0];

    return ToolNameResolver::resolve($tool);
}

it('restores streamed text as it arrives, even when a placeholder is split across deltas', function (): void {
    // The fake gateway streams one word per delta: "<", " in_pan_1", " >" arrive separately.
    SupportAgent::fake(['I noted < in_pan_1 > and <EMAIL_1> today.']);

    $stream = (new SupportAgent(['restoreResponse' => true]))->stream('PAN ABCPE1234F, mail a@b.com');

    $deltas = [];

    foreach ($stream as $event) {
        if ($event instanceof TextDelta) {
            $deltas[] = $event->delta;
        }
    }

    expect(implode('', $deltas))->toBe('I noted ABCPE1234F and a@b.com today.')
        ->and(implode('', $deltas))->not->toContain('<')
        ->and($deltas)->toContain('I', ' noted', ' today.')
        ->and($stream->text)->toBe('I noted ABCPE1234F and a@b.com today.');
});

it('leaves streamed text alone without restoreResponse', function (): void {
    SupportAgent::fake(['Noted <IN_PAN_1>.']);

    $stream = (new SupportAgent)->stream('PAN ABCPE1234F');
    $text = '';

    foreach ($stream as $event) {
        if ($event instanceof TextDelta) {
            $text .= $event->delta;
        }
    }

    expect($text)->toBe('Noted <IN_PAN_1>.');
});

it('streams restored text through the Vercel data protocol', function (): void {
    SupportAgent::fake(['Your PAN is <IN_PAN_1>.']);

    Route::get('/chat', fn () => (new SupportAgent(['restoreResponse' => true]))->stream('PAN ABCPE1234F')->usingVercelDataProtocol());

    $body = $this->get('/chat')->streamedContent();

    expect($body)->toContain('ABCPE1234F')->not->toContain('IN_PAN_1');
});
