<?php

declare(strict_types=1);

namespace Ladumor\Veil\Streaming;

use Ladumor\Veil\Detection\TokenFormat;
use Ladumor\Veil\Veil;

/**
 * Restores placeholders in a text that arrives in chunks, such as a streamed
 * model reply. A placeholder may be split across chunks ("<IN_", "PAN_1>"):
 * text that could still be the start of one is held back until the next
 * chunk shows whether it is, and everything else is released at once.
 *
 *   $unmasker = Veil::streamUnmasker('chat:42');
 *
 *   foreach ($chunks as $chunk) {
 *       echo $unmasker->push($chunk);
 *   }
 *
 *   echo $unmasker->flush();
 */
final class StreamUnmasker
{
    /**
     * The longest stretch of text held back while waiting for a placeholder
     * to end. Nothing Veil writes, even HTML-escaped, comes close to this.
     */
    public const MAX_HOLD = 96;

    private string $buffer = '';

    /** @var array<string, string>|null */
    private ?array $known = null;

    private readonly TokenFormat $tokens;

    /** @var list<string> */
    private readonly array $openers;

    private readonly string $allowed;

    public function __construct(private readonly Veil $veil, private readonly string $vault)
    {
        $this->tokens = $veil->tokenFormat();
        $this->openers = self::alternatives($this->tokens->prefix());
        $this->allowed = self::allowedPattern($this->tokens);
    }

    /**
     * Add a chunk and get back the restored text that is safe to release.
     */
    public function push(string $chunk): string
    {
        $this->buffer .= $chunk;

        $cut = $this->holdFrom($this->buffer);
        $ready = substr($this->buffer, 0, $cut);
        $this->buffer = substr($this->buffer, $cut);

        return $this->restore($ready);
    }

    /**
     * Release whatever is still held back, e.g. when the stream ends.
     */
    public function flush(): string
    {
        $rest = $this->buffer;
        $this->buffer = '';

        return $this->restore($rest);
    }

    /**
     * The text currently held back.
     */
    public function pending(): string
    {
        return $this->buffer;
    }

    /**
     * Where the held-back part of the buffer starts (its length if nothing is held).
     */
    private function holdFrom(string $buffer): int
    {
        $length = strlen($buffer);

        if ($length === 0 || $this->openers === []) {
            return $length;
        }

        // Never cut inside a placeholder that is already complete.
        $completeEnd = 0;

        if (preg_match_all($this->tokens->tolerantPattern(), $buffer, $matches, PREG_OFFSET_CAPTURE) > 0) {
            [$token, $offset] = $matches[0][count($matches[0]) - 1];
            $completeEnd = $offset + strlen($token);
        }

        $from = max($completeEnd, $length - self::MAX_HOLD);

        for ($position = $from; $position < $length; $position++) {
            if ($this->couldBeStart(substr($buffer, $position))) {
                return $position;
            }
        }

        return $length;
    }

    /**
     * Whether the tail could still grow into a placeholder.
     */
    private function couldBeStart(string $tail): bool
    {
        foreach ($this->openers as $opener) {
            if (str_starts_with($opener, $tail)) {
                return true;
            }

            if (str_starts_with($tail, $opener)) {
                return preg_match($this->allowed, substr($tail, strlen($opener))) === 1;
            }
        }

        return false;
    }

    private function restore(string $text): string
    {
        if ($text === '' || preg_match($this->tokens->tolerantPattern(), $text) !== 1) {
            return $text;
        }

        // Placeholders in a reply come from the masked input, so the vault is read once.
        $this->known ??= $this->veil->vault()->all($this->vault);

        return (string) preg_replace_callback(
            $this->tokens->tolerantPattern(),
            fn (array $match): string => $this->known[$this->tokens->canonical($match[1], $match[2])] ?? $match[0],
            $text,
        );
    }

    /**
     * Every way the model may write a literal: "<" also as "&lt;", "&#60;" or "\u003c".
     *
     * @return list<string>
     */
    private static function alternatives(string $literal): array
    {
        $out = [''];

        foreach (mb_str_split($literal) as $char) {
            $options = match ($char) {
                '<' => ['<', '&lt;', '&#60;', '\u003c'],
                '>' => ['>', '&gt;', '&#62;', '\u003e'],
                default => [$char],
            };

            $next = [];

            foreach ($out as $prefix) {
                foreach ($options as $option) {
                    $next[] = $prefix.$option;
                }
            }

            $out = $next;
        }

        return array_values(array_filter($out, static fn (string $value): bool => $value !== ''));
    }

    /**
     * What may follow the opening literal while a placeholder is still being
     * written: the type, the separator, the counter and the start of the
     * closing literal (escapes included), but never a complete one-character
     * closer such as ">", which would have ended it.
     */
    private static function allowedPattern(TokenFormat $tokens): string
    {
        $suffix = $tokens->suffix();
        $literals = $tokens->middle().(mb_strlen($suffix) > 1 ? $suffix : '');

        return '/^[A-Za-z0-9\s_\-&#;\\\\'.preg_quote($literals, '/').']*$/u';
    }
}
