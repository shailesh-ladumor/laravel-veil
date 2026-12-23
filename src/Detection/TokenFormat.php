<?php

declare(strict_types=1);

namespace Ladumor\Veil\Detection;

use Ladumor\Veil\Exceptions\VeilException;

/**
 * Builds placeholders such as <IN_PAN_1> and finds them again, strictly or tolerantly.
 */
final readonly class TokenFormat
{
    private string $prefix;

    private string $middle;

    private string $suffix;

    public function __construct(public string $format = '<%s_%d>')
    {
        if (preg_match('/^(.*)%s(.*)%d(.*)$/s', $format, $parts) !== 1 || str_contains($parts[1].$parts[2].$parts[3], '%')) {
            throw VeilException::invalidTokenFormat($format);
        }

        [, $this->prefix, $this->middle, $this->suffix] = $parts;
    }

    /**
     * The literal before the type, e.g. "<".
     */
    public function prefix(): string
    {
        return $this->prefix;
    }

    /**
     * The literal between the type and the counter, e.g. "_".
     */
    public function middle(): string
    {
        return $this->middle;
    }

    /**
     * The literal after the counter, e.g. ">".
     */
    public function suffix(): string
    {
        return $this->suffix;
    }

    public function make(string $type, int $counter): string
    {
        return $this->prefix.$type.$this->middle.$counter.$this->suffix;
    }

    /**
     * Matches placeholders exactly as Veil writes them.
     */
    public function strictPattern(): string
    {
        return '/'.preg_quote($this->prefix, '/').'([A-Z][A-Z0-9_]*?)'.preg_quote($this->middle, '/').'(\d+)'.preg_quote($this->suffix, '/').'/u';
    }

    /**
     * Matches placeholders the way a model may echo them back: any case, extra
     * spaces, "-" or " " instead of "_", and HTML-escaped angle brackets.
     */
    public function tolerantPattern(): string
    {
        return '/'.$this->tolerant($this->prefix)
            .'\s*([A-Za-z][A-Za-z0-9]*(?:[\s_\-]+[A-Za-z][A-Za-z0-9]*)*?)\s*'
            .$this->tolerant($this->middle)
            .'\s*(\d+)\s*'
            .$this->tolerant($this->suffix).'/iu';
    }

    /**
     * Rebuild the canonical placeholder from a tolerant match.
     */
    public function canonical(string $type, string $counter): string
    {
        $type = strtoupper((string) preg_replace('/[\s\-_]+/u', '_', trim($type)));

        return $this->make($type, (int) $counter);
    }

    /**
     * The type and counter of a placeholder Veil wrote, or null.
     *
     * @return array{0: string, 1: int}|null
     */
    public function parse(string $token): ?array
    {
        if (preg_match($this->strictPattern(), $token, $match) !== 1 || $match[0] !== $token) {
            return null;
        }

        return [$match[1], (int) $match[2]];
    }

    private function tolerant(string $literal): string
    {
        $pattern = '';

        foreach (mb_str_split($literal) as $char) {
            $pattern .= match (true) {
                $char === '<' => '(?:<|&lt;|&#60;|\\\\u003c)',
                $char === '>' => '(?:>|&gt;|&#62;|\\\\u003e)',
                $char === '_' || $char === '-' || trim($char) === '' => '[\s_\-]*',
                default => preg_quote($char, '/'),
            };
        }

        return $pattern;
    }
}
