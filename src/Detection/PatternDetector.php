<?php

declare(strict_types=1);

namespace Ladumor\Veil\Detection;

use Ladumor\Veil\Exceptions\VeilException;

/**
 * A detector built from a regex in config("veil.patterns"), for identifiers of your own
 * app such as customer IDs or employee codes:
 *
 *   'patterns' => [
 *       'CUSTOMER_ID' => '/\bCUST-\d{6}\b/',
 *       'EMPLOYEE_CODE' => [
 *           'pattern' => '/\bE\d{5}\b/',
 *           'context' => ['employee', 'staff'],
 *           'requires_context' => true,
 *           'confidence' => 0.8,
 *       ],
 *   ],
 *
 * A named group "value" masks only that part of the match: '/order (?<value>\d{8})/i'.
 */
final class PatternDetector extends RegexDetector
{
    public const DEFAULT_CONFIDENCE = 0.9;

    /**
     * @param  list<string>  $context
     */
    public function __construct(
        private readonly string $type,
        private readonly string $pattern,
        private readonly float $score = self::DEFAULT_CONFIDENCE,
        private readonly array $context = [],
        private readonly bool $contextRequired = false,
    ) {
        if (preg_match('/^[A-Z][A-Z0-9_]*$/', $type) !== 1) {
            throw VeilException::invalidPatternType($type);
        }

        if (@preg_match($pattern, '') === false) {
            throw VeilException::invalidPattern($type, $pattern);
        }

        if ($score < 0.0 || $score > 1.0) {
            throw VeilException::invalidPatternConfidence($type);
        }
    }

    /**
     * Build a detector from one config("veil.patterns") entry: a regex, or an array with
     * "pattern" and optionally "context", "requires_context" and "confidence".
     *
     * @param  string|array<string, mixed>  $definition
     */
    public static function fromConfig(string $type, string|array $definition): self
    {
        $type = strtoupper((string) preg_replace('/[.\-\s]+/', '_', trim($type)));

        if (is_string($definition)) {
            return new self($type, $definition);
        }

        $pattern = $definition['pattern'] ?? null;
        $confidence = $definition['confidence'] ?? self::DEFAULT_CONFIDENCE;

        if (! is_string($pattern) || ! is_numeric($confidence)) {
            throw VeilException::invalidPattern($type, is_string($pattern) ? $pattern : '');
        }

        /** @var list<string> $context */
        $context = array_values(array_filter((array) ($definition['context'] ?? []), 'is_string'));

        return new self($type, $pattern, (float) $confidence, $context, (bool) ($definition['requires_context'] ?? false));
    }

    public function type(): string
    {
        return $this->type;
    }

    protected function pattern(): string
    {
        return $this->pattern;
    }

    protected function normalize(string $value): string
    {
        return $value;
    }

    protected function validate(string $normalized): bool
    {
        return true;
    }

    /**
     * @return list<string>
     */
    protected function defaultContextWords(): array
    {
        return $this->context;
    }

    protected function confidence(string $raw, bool $hasContext): ?float
    {
        return $this->contextRequired && ! $hasContext ? null : $this->score;
    }
}
