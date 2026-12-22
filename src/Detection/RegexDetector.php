<?php

declare(strict_types=1);

namespace Ladumor\Veil\Detection;

use Ladumor\Veil\Contracts\Detector;
use Ladumor\Veil\Contracts\ValidatesValue;

/**
 * Base class for format + checksum + context-word detectors.
 *
 * Confidence rules:
 *  - checksum detectors: 0.95, or 1.0 with a context word nearby
 *  - format-only detectors: 0.6, or 0.85 with a context word nearby
 *  - detectors that require context produce nothing without a context word
 */
abstract class RegexDetector implements Detector, ValidatesValue
{
    /**
     * How many characters before and after a candidate are searched for context words.
     */
    protected const int CONTEXT_WINDOW = 40;

    /** @var list<string>|null */
    private ?array $contextWords = null;

    private ?string $contextPattern = null;

    abstract public function type(): string;

    /**
     * The regex finding candidates, delimiters and flags included. Use the "u" flag.
     */
    abstract protected function pattern(): string;

    /**
     * Strictly validate a normalised candidate.
     */
    abstract protected function validate(string $normalized): bool;

    /**
     * Whether validate() verifies a check digit (raises the confidence).
     */
    protected function hasChecksum(): bool
    {
        return false;
    }

    /**
     * Whether a context word must appear near the given candidate for it to count.
     */
    protected function requiresContext(string $raw): bool
    {
        return false;
    }

    /**
     * @return list<string>
     */
    protected function defaultContextWords(): array
    {
        return [];
    }

    protected function baseConfidence(): float
    {
        return $this->hasChecksum() ? 0.95 : 0.6;
    }

    protected function contextConfidence(): float
    {
        return $this->hasChecksum() ? 1.0 : 0.85;
    }

    /**
     * The confidence of a valid candidate, or null to discard it.
     */
    protected function confidence(string $raw, bool $hasContext): ?float
    {
        if ($hasContext) {
            return $this->contextConfidence();
        }

        return $this->requiresContext($raw) ? null : $this->baseConfidence();
    }

    /**
     * Remove separators (whitespace, dashes, dots, slashes) and uppercase.
     */
    protected function normalize(string $value): string
    {
        return strtoupper((string) preg_replace('/[\s.\-\/]+/u', '', $value));
    }

    /**
     * Shrink a raw match before validation, e.g. to cut trailing characters
     * the pattern was too greedy about. Return null to discard the match.
     */
    protected function extract(string $raw): ?string
    {
        return $raw;
    }

    /**
     * @param  list<string>  $words
     */
    public function withContextWords(array $words): static
    {
        $clone = clone $this;
        $clone->contextWords = array_values($words);
        $clone->contextPattern = null;

        return $clone;
    }

    /**
     * @return list<string>
     */
    public function contextWords(): array
    {
        return $this->contextWords ?? $this->defaultContextWords();
    }

    public function isValid(string $value): bool
    {
        $value = trim($value);

        if ($value === '' || preg_match($this->pattern(), $value, $match) !== 1 || $match[0] !== $value) {
            return false;
        }

        $extracted = $this->extract($value);

        return $extracted === $value && $this->validate($this->normalize($value));
    }

    /**
     * @return iterable<Finding>
     */
    public function detect(string $text): iterable
    {
        if ($text === '' || preg_match_all($this->pattern(), $text, $matches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER) === false) {
            return [];
        }

        $findings = [];

        foreach ($matches as $match) {
            [$raw, $start] = $match['value'] ?? $match[0];

            if ($start < 0 || $raw === '') {
                continue;
            }

            $raw = $this->extract($raw);

            if ($raw === null || $raw === '' || ! $this->validate($this->normalize($raw))) {
                continue;
            }

            $end = $start + strlen($raw);
            $confidence = $this->confidence($raw, $this->hasContext($text, $start, $end));

            if ($confidence === null) {
                continue;
            }

            $findings[] = new Finding($this->type(), $raw, $start, $end, $confidence);
        }

        return $findings;
    }

    protected function hasContext(string $text, int $start, int $end): bool
    {
        $pattern = $this->contextPattern();

        if ($pattern === null) {
            return false;
        }

        $before = mb_substr(substr($text, 0, $start), -static::CONTEXT_WINDOW);
        $after = mb_substr(substr($text, $end), 0, static::CONTEXT_WINDOW);

        return preg_match($pattern, $before) === 1 || preg_match($pattern, $after) === 1;
    }

    private function contextPattern(): ?string
    {
        if ($this->contextPattern !== null) {
            return $this->contextPattern;
        }

        $words = array_filter($this->contextWords(), static fn (string $word): bool => trim($word) !== '');

        if ($words === []) {
            return null;
        }

        $alternatives = implode('|', array_map(
            static fn (string $word): string => preg_replace('/\s+/u', '\s+', preg_quote(trim($word), '/')) ?? '',
            $words,
        ));

        return $this->contextPattern = '/(?<![\p{L}\p{M}\p{N}])(?:'.$alternatives.')(?![\p{L}\p{M}\p{N}])/iu';
    }
}
