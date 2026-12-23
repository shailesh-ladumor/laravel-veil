<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\BR;

use Ladumor\Veil\Detection\RegexDetector;

/**
 * Pix random key (chave aleatória): a UUID such as
 * 123e4567-e89b-42d3-a456-426614174000. UUIDs are everywhere, so a context
 * word such as "pix" is required.
 *
 * Pix keys that are a CPF, CNPJ, e-mail address or phone number are found by
 * those detectors.
 *
 * Source: Banco Central do Brasil, Regulamento Pix (https://www.bcb.gov.br/estabilidadefinanceira/pix)
 */
final class PixDetector extends RegexDetector
{
    public function type(): string
    {
        return 'BR_PIX';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-])[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}(?![\w\-])/iu';
    }

    protected function requiresContext(string $raw): bool
    {
        return true;
    }

    protected function defaultContextWords(): array
    {
        return ['pix', 'chave pix', 'chave aleatória', 'chave aleatoria', 'chave'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^[0-9A-F]{32}$/', $normalized) === 1 && $normalized !== str_repeat('0', 32);
    }
}
