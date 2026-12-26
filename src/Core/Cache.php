<?php

declare(strict_types=1);

namespace App\Core;

use Predis\Client;

final class Cache
{
    private const DEFAULT_TTL = 3600;

    private ?Client $client = null;

    public function __construct(private readonly Config $config)
    {
    }

    /**
     * @return array<int|string, mixed>|null
     */
    public function get(string $key): ?array
    {
        try {
            $cached = $this->client()->get($key);

            if ($cached === null) {
                return null;
            }

            $decoded = json_decode((string) $cached, true);

            return is_array($decoded) ? $decoded : null;
        } catch (\Throwable $e) {
            error_log(sprintf('Cache read failed for "%s": %s', $key, $e->getMessage()));

            return null;
        }
    }

    /**
     * @param array<int|string, mixed> $data
     */
    public function set(string $key, array $data, int $ttl = self::DEFAULT_TTL): void
    {
        try {
            $this->client()->setex($key, $ttl, (string) json_encode($data));
        } catch (\Throwable $e) {
            error_log(sprintf('Cache write failed for "%s": %s', $key, $e->getMessage()));
        }
    }

    public function delete(string $key): void
    {
        try {
            $this->client()->del([$key]);
        } catch (\Throwable $e) {
            error_log(sprintf('Cache delete failed for "%s": %s', $key, $e->getMessage()));
        }
    }

    /**
     * Cache-aside: return cached data or compute, store and return it.
     *
     * @param callable():array<int|string, mixed> $callback
     * @return array<int|string, mixed>|null
     */
    public function remember(string $key, int $ttl, callable $callback): ?array
    {
        $cached = $this->get($key);

        if ($cached !== null) {
            return $cached;
        }

        $data = $callback();
        $this->set($key, $data, $ttl);

        return $data;
    }

    public function invalidate(string $pattern): void
    {
        try {
            $keys = $this->client()->keys($pattern);

            if (! empty($keys)) {
                $this->client()->del($keys);
            }
        } catch (\Throwable $e) {
            error_log(sprintf('Cache invalidate failed for "%s": %s', $pattern, $e->getMessage()));
        }
    }

    public function isConnected(): bool
    {
        try {
            return (string) $this->client()->ping() !== '';
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function client(): Client
    {
        if ($this->client === null) {
            $this->client = new Client([
                'scheme' => 'tcp',
                'host'   => (string) $this->config->get('REDIS_HOST', 'redis'),
                'port'   => (int) $this->config->get('REDIS_PORT', 6379),
            ]);
        }

        return $this->client;
    }
}
