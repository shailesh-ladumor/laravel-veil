<?php

declare(strict_types=1);

namespace Ladumor\Veil\Contracts;

interface Vault
{
    /**
     * Store a placeholder => original value pair.
     */
    public function put(string $vaultId, string $token, string $value): void;

    /**
     * Get the original value of a placeholder.
     */
    public function get(string $vaultId, string $token): ?string;

    /**
     * Every placeholder => value pair of the vault, in insertion order.
     *
     * @return array<string, string>
     */
    public function all(string $vaultId): array;

    /**
     * Remove every pair of the vault.
     */
    public function forget(string $vaultId): void;
}
