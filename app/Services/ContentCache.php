<?php

namespace App\Services;

use Closure;
use Illuminate\Contracts\Cache\Repository;

/**
 * Versioned cache for public content reads. flush() bumps the version so all
 * previously cached keys become unreachable at once (works on every cache
 * store, no tags needed); stale entries expire through their TTL.
 */
class ContentCache
{
    private const VERSION_KEY = 'fitsport:content:version';

    public function __construct(
        private readonly Repository $cache,
        private readonly int $ttlSeconds = 86400,
    ) {}

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function remember(string $key, Closure $callback, ?int $ttlSeconds = null): mixed
    {
        return $this->cache->remember($this->key($key), $ttlSeconds ?? $this->ttlSeconds, $callback);
    }

    public function forget(string $key): void
    {
        $this->cache->forget($this->key($key));
    }

    public function flush(): void
    {
        // A fresh random token avoids races between concurrent increments.
        $this->cache->forever(self::VERSION_KEY, bin2hex(random_bytes(8)));
    }

    public function version(): string
    {
        $version = $this->cache->get(self::VERSION_KEY);

        if (! is_string($version) || $version === '') {
            $version = bin2hex(random_bytes(8));
            $this->cache->forever(self::VERSION_KEY, $version);
        }

        return $version;
    }

    public function key(string $key): string
    {
        return 'fitsport:content:'.$this->version().':'.$key;
    }
}
