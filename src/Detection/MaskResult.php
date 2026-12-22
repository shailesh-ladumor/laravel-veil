<?php

declare(strict_types=1);

namespace Ladumor\Veil\Detection;

use Stringable;

/**
 * The outcome of Veil::mask().
 */
final readonly class MaskResult implements Stringable
{
    /**
     * @param  list<Finding>  $findings  Offsets refer to the original text.
     * @param  array<string, string>  $replacements  Original value => replacement, in order of appearance.
     */
    public function __construct(
        public string $text,
        public array $findings,
        public ?string $vaultId,
        public string $mode,
        public array $replacements = [],
    ) {}

    public function hasFindings(): bool
    {
        return $this->findings !== [];
    }

    /**
     * @return list<string>
     */
    public function types(): array
    {
        return array_values(array_unique(array_map(static fn (Finding $finding): string => $finding->type, $this->findings)));
    }

    public function __toString(): string
    {
        return $this->text;
    }
}
