<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Services;

use Closure;
use Illuminate\Support\Facades\DB;
use SohrabAzinfar\Taxonomy\Exceptions\InvalidMetadataException;
use SohrabAzinfar\Taxonomy\Exceptions\TermNotFoundException;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\Support\TaxonomyCache;

final class TermMetadataService
{
    public function __construct(private readonly TaxonomyCache $cache) {}

    public function set(Term $term, string $key, mixed $value): Term
    {
        $this->assertKey($key);
        $this->assertJsonCompatible($value, $key);

        return $this->mutate($term, static function (array $meta) use ($key, $value): array {
            $meta[$key] = $value;

            return $meta;
        });
    }

    public function get(Term $term, string $key, mixed $default = null): mixed
    {
        $this->assertKey($key);

        $meta = $term->meta ?? [];

        return array_key_exists($key, $meta) ? $meta[$key] : $default;
    }

    public function remove(Term $term, string $key): Term
    {
        $this->assertKey($key);

        return $this->mutate($term, static function (array $meta) use ($key): array {
            unset($meta[$key]);

            return $meta;
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function all(Term $term): array
    {
        /** @var array<string, mixed> $meta */
        $meta = $term->meta ?? [];

        return $meta;
    }

    /**
     * @param  Closure(array<string, mixed>): array<string, mixed>  $callback
     */
    private function mutate(Term $term, Closure $callback): Term
    {
        $mutated = DB::transaction(function () use ($term, $callback): Term {
            $locked = Term::withTrashed()->whereKey($term->getKey())->lockForUpdate()->first();

            if ($locked === null) {
                throw TermNotFoundException::forIdentifier($term->getKey());
            }

            /** @var array<string, mixed> $meta */
            $meta = $locked->meta ?? [];

            $locked->meta = $callback($meta);
            $locked->save();

            $term->setRawAttributes($locked->getAttributes(), true);

            return $term;
        });

        $this->cache->invalidate($mutated->taxonomy, $mutated->language);

        return $mutated;
    }

    private function assertKey(string $key): void
    {
        if (trim($key) === '') {
            throw InvalidMetadataException::invalidKey($key);
        }
    }

    private function assertJsonCompatible(mixed $value, string $path): void
    {
        if ($value === null || is_string($value) || is_bool($value) || is_int($value)) {
            return;
        }

        if (is_float($value)) {
            if (is_nan($value) || is_infinite($value)) {
                throw InvalidMetadataException::unsupportedValue($path, 'non-finite float');
            }

            return;
        }

        if (is_array($value)) {
            foreach ($value as $nestedKey => $nestedValue) {
                $this->assertJsonCompatible($nestedValue, $path.'.'.(string) $nestedKey);
            }

            return;
        }

        throw InvalidMetadataException::unsupportedValue($path, get_debug_type($value));
    }
}
