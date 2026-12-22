<?php

declare(strict_types=1);

namespace Ladumor\Veil\Vault;

use Ladumor\Veil\Contracts\Vault;

/**
 * In-memory vault: lives for the current request or job only.
 */
final class ArrayVault implements Vault
{
    /** @var array<string, array<string, string>> */
    private array $vaults = [];

    public function put(string $vaultId, string $token, string $value): void
    {
        $this->vaults[$vaultId][$token] = $value;
    }

    public function get(string $vaultId, string $token): ?string
    {
        return $this->vaults[$vaultId][$token] ?? null;
    }

    public function all(string $vaultId): array
    {
        return $this->vaults[$vaultId] ?? [];
    }

    public function forget(string $vaultId): void
    {
        unset($this->vaults[$vaultId]);
    }
}
