<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Support;

use Closure;
use Illuminate\Contracts\Cache\Factory;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Internal cache layer for deterministic hierarchy reads.
 *
 * Keys are versioned with opaque tokens instead of cache tags so every
 * standard Laravel cache store can be used. Data entries are wrapped in an
 * array so a cached null is distinguishable from a cache miss.
 */
final class TaxonomyCache
{
    private const PREFIX = 'taxonomy:cache';

    private const TOKEN_LENGTH = 40;

    public function __construct(
        private readonly Factory $cache,
        private readonly ConfigRepository $config,
    ) {}

    /**
     * @template TValue
     *
     * @param  Closure():TValue  $callback
     * @return TValue
     */
    public function remember(string $taxonomy, string $language, string $segment, Closure $callback): mixed
    {
        if (! $this->active()) {
            return $callback();
        }

        $key = $this->dataKey($taxonomy, $language, $segment);
        $cached = $this->repository()->get($key);

        if (is_array($cached) && array_key_exists('value', $cached)) {
            /** @var TValue $value */
            $value = $cached['value'];

            return $value;
        }

        $value = $callback();

        $this->repository()->put($key, ['value' => $value], $this->ttl());

        return $value;
    }

    /**
     * Invalidate every cached entry for one taxonomy and language after the
     * outermost database transaction commits.
     */
    public function invalidate(string $taxonomy, string $language): void
    {
        if (! $this->active()) {
            return;
        }

        $key = $this->scopeTokenKey($taxonomy, $language);

        DB::afterCommit(function () use ($key): void {
            $this->rotate($key);
        });
    }

    public function clearTaxonomy(string $taxonomy): void
    {
        $this->rotate($this->taxonomyTokenKey($taxonomy));
    }

    public function clear(): void
    {
        $this->rotate($this->globalTokenKey());
    }

    private function active(): bool
    {
        return $this->enabled() && $this->ttl() > 0;
    }

    private function enabled(): bool
    {
        return (bool) $this->config->get('taxonomy.cache.enabled', false);
    }

    private function ttl(): int
    {
        $ttl = $this->config->get('taxonomy.cache.ttl', 0);

        return is_int($ttl) ? $ttl : 0;
    }

    private function dataKey(string $taxonomy, string $language, string $segment): string
    {
        return implode(':', [
            self::PREFIX,
            'data',
            rawurlencode($taxonomy),
            rawurlencode($language),
            $this->token($this->globalTokenKey()),
            $this->token($this->taxonomyTokenKey($taxonomy)),
            $this->token($this->scopeTokenKey($taxonomy, $language)),
            $segment,
        ]);
    }

    private function token(string $key): string
    {
        $token = $this->repository()->get($key);

        if (is_string($token) && $token !== '') {
            return $token;
        }

        return $this->rotate($key);
    }

    private function rotate(string $key): string
    {
        $token = Str::random(self::TOKEN_LENGTH);

        $this->repository()->forever($key, $token);

        return $token;
    }

    private function globalTokenKey(): string
    {
        return self::PREFIX.':version:global';
    }

    private function taxonomyTokenKey(string $taxonomy): string
    {
        return self::PREFIX.':version:taxonomy:'.rawurlencode($taxonomy);
    }

    private function scopeTokenKey(string $taxonomy, string $language): string
    {
        return self::PREFIX.':version:scope:'.rawurlencode($taxonomy).':'.rawurlencode($language);
    }

    private function repository(): Repository
    {
        return $this->cache->store();
    }
}
