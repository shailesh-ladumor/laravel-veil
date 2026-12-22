<?php

declare(strict_types=1);

namespace Ladumor\Veil\Detectors\Global;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * IPv4 and IPv6 addresses, validated with PHP's filter_var.
 *
 * Sources: RFC 791 (IPv4), RFC 4291 section 2.2 (IPv6 text form).
 */
final class IpAddressDetector extends RegexDetector
{
    public function type(): string
    {
        return 'IP_ADDRESS';
    }

    protected function pattern(): string
    {
        return '/(?<![\w.:])(?:(?:\d{1,3}\.){3}\d{1,3}|(?=[0-9A-Fa-f:]*:[0-9A-Fa-f:]*:)[0-9A-Fa-f]{0,4}(?::[0-9A-Fa-f]{0,4}){2,7})(?![\w:]|\.\d)/u';
    }

    protected function normalize(string $value): string
    {
        return $value;
    }

    protected function validate(string $normalized): bool
    {
        return filter_var($normalized, FILTER_VALIDATE_IP) !== false;
    }

    /**
     * @return list<string>
     */
    protected function defaultContextWords(): array
    {
        return ['ip', 'ip address', 'ipv4', 'ipv6', 'IP-Adresse', 'host', 'client'];
    }

    protected function baseConfidence(): float
    {
        return 0.7;
    }
}
