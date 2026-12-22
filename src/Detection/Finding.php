<?php

declare(strict_types=1);

namespace Ladumor\Veil\Detection;

use InvalidArgumentException;
use JsonSerializable;

/**
 * A piece of personal data found in a text.
 *
 * $start and $end are byte offsets into the scanned (UTF-8) string; $end is exclusive.
 */
final readonly class Finding implements JsonSerializable
{
    public function __construct(
        public string $type,
        public string $value,
        public int $start,
        public int $end,
        public float $confidence,
    ) {
        if ($end <= $start) {
            throw new InvalidArgumentException('A finding must span at least one byte.');
        }
    }

    public function length(): int
    {
        return $this->end - $this->start;
    }

    public function overlaps(self $other): bool
    {
        return $this->start < $other->end && $other->start < $this->end;
    }

    public function withConfidence(float $confidence): self
    {
        return new self($this->type, $this->value, $this->start, $this->end, $confidence);
    }

    /**
     * @return array{type: string, value: string, start: int, end: int, confidence: float}
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'value' => $this->value,
            'start' => $this->start,
            'end' => $this->end,
            'confidence' => $this->confidence,
        ];
    }

    /**
     * @return array{type: string, value: string, start: int, end: int, confidence: float}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
