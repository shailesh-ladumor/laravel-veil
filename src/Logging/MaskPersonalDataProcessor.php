<?php

declare(strict_types=1);

namespace Ladumor\Veil\Logging;

use Ladumor\Veil\Veil;
use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;
use Stringable;
use Throwable;

/**
 * Monolog processor that redacts personal data in the message, context and extra.
 * Always irreversible ("redact" or "mask" mode): logs never depend on a vault.
 * Objects other than Stringable ones, and exceptions, are left untouched.
 */
final class MaskPersonalDataProcessor implements ProcessorInterface
{
    private const MAX_DEPTH = 8;

    public function __construct(
        private readonly string $mode = Veil::MODE_REDACT,
        private readonly ?Veil $veil = null,
    ) {}

    public function __invoke(LogRecord $record): LogRecord
    {
        /** @var array<mixed> $context */
        $context = $this->maskArray($record->context, 0);
        /** @var array<mixed> $extra */
        $extra = $this->maskArray($record->extra, 0);

        return $record->with(
            message: $this->maskString($record->message),
            context: $context,
            extra: $extra,
        );
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    private function maskArray(array $values, int $depth): array
    {
        if ($depth >= self::MAX_DEPTH) {
            return $values;
        }

        foreach ($values as $key => $value) {
            $values[$key] = match (true) {
                is_string($value) => $this->maskString($value),
                is_int($value), is_float($value) => $this->maskNumber($value),
                is_array($value) => $this->maskArray($value, $depth + 1),
                $value instanceof Throwable => $value,
                $value instanceof Stringable => $this->maskString((string) $value),
                default => $value,
            };
        }

        return $values;
    }

    private function maskNumber(int|float $value): int|float|string
    {
        $masked = $this->maskString((string) $value);

        return $masked === (string) $value ? $value : $masked;
    }

    private function maskString(string $value): string
    {
        if (trim($value) === '') {
            return $value;
        }

        return ($this->veil ?? app(Veil::class))->mask($value, mode: $this->mode === Veil::MODE_MASK ? Veil::MODE_MASK : Veil::MODE_REDACT)->text;
    }
}
