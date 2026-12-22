<?php

declare(strict_types=1);

namespace Ladumor\Veil\Vault;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Encryption\StringEncrypter;
use Ladumor\Veil\Contracts\Vault;
use Throwable;

/**
 * Keeps each vault as one cache entry, optionally encrypted with the app key.
 * The TTL is renewed on every write.
 */
final class CacheVault implements Vault
{
    public function __construct(
        private readonly Repository $cache,
        private readonly int $ttl = 3600,
        private readonly string $prefix = 'veil:',
        private readonly ?StringEncrypter $encrypter = null,
    ) {}

    public function put(string $vaultId, string $token, string $value): void
    {
        $map = $this->all($vaultId);
        $map[$token] = $value;

        $this->cache->put($this->key($vaultId), $this->encode($map), $this->ttl);
    }

    public function get(string $vaultId, string $token): ?string
    {
        return $this->all($vaultId)[$token] ?? null;
    }

    public function all(string $vaultId): array
    {
        return $this->decode($this->cache->get($this->key($vaultId)));
    }

    public function forget(string $vaultId): void
    {
        $this->cache->forget($this->key($vaultId));
    }

    private function key(string $vaultId): string
    {
        return $this->prefix.hash('sha256', $vaultId);
    }

    /**
     * @param  array<string, string>  $map
     */
    private function encode(array $map): string
    {
        $json = (string) json_encode($map, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return $this->encrypter?->encryptString($json) ?? $json;
    }

    /**
     * @return array<string, string>
     */
    private function decode(mixed $payload): array
    {
        if (! is_string($payload) || $payload === '') {
            return [];
        }

        try {
            $json = $this->encrypter?->decryptString($payload) ?? $payload;
            $map = json_decode($json, true, 4, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return [];
        }

        if (! is_array($map)) {
            return [];
        }

        $clean = [];

        foreach ($map as $token => $value) {
            if (is_string($value)) {
                $clean[(string) $token] = $value;
            }
        }

        return $clean;
    }
}
