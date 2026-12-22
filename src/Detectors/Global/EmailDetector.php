<?php

declare(strict_types=1);

namespace Ladumor\Veil\Detectors\Global;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * E-mail addresses: a pragmatic subset of RFC 5322 (dot-atom local part, DNS domain).
 *
 * Source: https://www.rfc-editor.org/rfc/rfc5322#section-3.4.1
 */
final class EmailDetector extends RegexDetector
{
    public function type(): string
    {
        return 'EMAIL';
    }

    protected function pattern(): string
    {
        return '/(?<![\w.%+\-@])[A-Za-z0-9!#$%&\'*+\/=?^_`{|}~\-]+(?:\.[A-Za-z0-9!#$%&\'*+\/=?^_`{|}~\-]+)*@(?:[A-Za-z0-9](?:[A-Za-z0-9\-]{0,61}[A-Za-z0-9])?\.)+[A-Za-z]{2,63}(?![\w\-@])/u';
    }

    protected function normalize(string $value): string
    {
        return $value;
    }

    protected function validate(string $normalized): bool
    {
        [$local, $domain] = explode('@', $normalized, 2) + [1 => ''];

        return strlen($local) <= 64 && strlen($domain) <= 253;
    }

    protected function baseConfidence(): float
    {
        return 0.95;
    }

    protected function contextConfidence(): float
    {
        return 0.95;
    }
}
