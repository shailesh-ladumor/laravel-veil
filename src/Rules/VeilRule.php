<?php

declare(strict_types=1);

namespace Ladumor\Veil\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Lang;
use Ladumor\Veil\Veil;

/**
 * Validates that a value is a well-formed identifier of the given type.
 *
 *   'pan' => ['required', 'veil:in.pan']
 *   'pan' => ['required', new VeilRule('IN_PAN')]
 */
final class VeilRule implements ValidationRule
{
    public const MESSAGE = 'veil::validation.invalid';

    public readonly string $type;

    public function __construct(string $type)
    {
        $this->type = self::typeFrom($type);
    }

    /**
     * "in.pan" => "IN_PAN", "de.tax-id" => "DE_TAX_ID", "email" => "EMAIL".
     */
    public static function typeFrom(string $type): string
    {
        return strtoupper((string) preg_replace('/[.\-\s]+/', '_', trim($type)));
    }

    public function passes(mixed $value): bool
    {
        if (! is_string($value) && ! is_int($value)) {
            return false;
        }

        return $this->type !== '' && app(Veil::class)->isValid($this->type, (string) $value);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->passes($value)) {
            $fail(self::MESSAGE)->translate(['type' => $this->label()]);
        }
    }

    /**
     * Human label of the type, e.g. "PAN" for IN_PAN.
     */
    public function label(): string
    {
        $key = 'veil::validation.types.'.$this->type;
        $label = Lang::get($key);

        return is_string($label) && $label !== $key ? $label : $this->type;
    }
}
