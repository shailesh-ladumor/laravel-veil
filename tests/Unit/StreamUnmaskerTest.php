<?php

declare(strict_types=1);

use Ladumor\Veil\Facades\Veil;
use Ladumor\Veil\Streaming\StreamUnmasker;

beforeEach(function (): void {
    $this->veil(['countries' => ['IN']]);
    Veil::mask('PAN ABCPE1234F, mail a@b.com', vault: 'chat:7');
});

/**
 * Push the chunks one by one and return everything released, flush included.
 *
 * @param  list<string>  $chunks
 * @return list<string>
 */
function streamed(array $chunks, string $vault = 'chat:7'): array
{
    $unmasker = Veil::streamUnmasker($vault);
    $out = [];

    foreach ($chunks as $chunk) {
        $out[] = $unmasker->push($chunk);
    }

    $out[] = $unmasker->flush();

    return $out;
}

it('restores placeholders split across chunks', function (array $chunks, string $expected): void {
    expect(implode('', streamed($chunks)))->toBe($expected);
})->with([
    'whole' => [['I noted <IN_PAN_1>.'], 'I noted ABCPE1234F.'],
    'split in the type' => [['I noted <IN_', 'PAN_1>.'], 'I noted ABCPE1234F.'],
    'one character at a time' => [str_split('I noted <IN_PAN_1> and <EMAIL_1>.'), 'I noted ABCPE1234F and a@b.com.'],
    'split in the counter' => [['<IN_PAN_', '1', '> ok'], 'ABCPE1234F ok'],
    'html escaped' => [['x &lt;IN_PA', 'N_1&g', 't; y'], 'x ABCPE1234F y'],
    'json escaped' => [['x \u00', '3cIN_PAN_1\u003e y'], 'x ABCPE1234F y'],
    'reformatted by the model' => [['< in pan', ' 1 >'], 'ABCPE1234F'],
    'unicode around' => [['मेरा <IN_', 'PAN_1> है'], 'मेरा ABCPE1234F है'],
    'unknown placeholder' => [['<IN_PAN_', '9> stays'], '<IN_PAN_9> stays'],
]);

it('releases plain text at once and holds back only a possible placeholder', function (): void {
    expect(streamed(['Hello ', 'world, ', 'see <IN_', 'PAN_1>', ' bye']))
        ->toBe(['Hello ', 'world, ', 'see ', 'ABCPE1234F', ' bye', '']);
});

it('lets go of text that turns out not to be a placeholder', function (): void {
    expect(streamed(['a < b', ', c']))->toBe(['a ', '< b, c', ''])
        ->and(streamed(['1 <', '= 2']))->toBe(['1 ', '<= 2', ''])
        ->and(streamed(['<b>bold</b>']))->toBe(['<b>bold</b>', '']);
});

it('releases an unfinished placeholder on flush', function (): void {
    expect(streamed(['cut off <IN_PAN']))->toBe(['cut off ', '<IN_PAN']);
});

it('never holds more than MAX_HOLD bytes', function (): void {
    $unmasker = Veil::streamUnmasker('chat:7');
    $unmasker->push('<IN_'.str_repeat('A', StreamUnmasker::MAX_HOLD));

    expect(strlen($unmasker->pending()))->toBeLessThanOrEqual(StreamUnmasker::MAX_HOLD);
});

it('works with a custom token format', function (): void {
    $this->veil(['countries' => ['IN'], 'token_format' => '[[%s:%d]]']);
    Veil::mask('PAN ABCPE1234F', vault: 'custom');

    expect(implode('', streamed(['see [', '[IN_PAN', ':1]', '] ok'], 'custom')))->toBe('see ABCPE1234F ok');
});

it('restores an iterable of chunks with unmaskStream()', function (): void {
    $chunks = (function () {
        yield 'I noted <IN';
        yield '_PAN_1>';
        yield '';
        yield ' and <EMAIL_1>.';
    })();

    expect(iterator_to_array(Veil::unmaskStream($chunks, vault: 'chat:7'), false))
        ->toBe(['I noted ', 'ABCPE1234F', ' and a@b.com.']);
});

it('reads the vault once per stream', function (): void {
    $unmasker = Veil::streamUnmasker('chat:7');

    expect($unmasker->push('<IN_PAN_1>'))->toBe('ABCPE1234F');

    Veil::forget('chat:7');

    expect($unmasker->push(' <EMAIL_1>'))->toBe(' a@b.com');
});
