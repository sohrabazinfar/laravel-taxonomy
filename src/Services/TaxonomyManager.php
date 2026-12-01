<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Services;

use Illuminate\Database\Eloquent\Model;
use SohrabAzinfar\Taxonomy\Builders\TermBuilder;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\Support\TaxonomyCache;

/**
 * Thin delegator for the public facade.
 *
 * Every method forwards to an existing service; no domain logic lives here.
 */
final class TaxonomyManager
{
    public function __construct(
        private readonly TermQueryService $queries,
        private readonly TermLifecycleService $lifecycle,
        private readonly TermMetadataService $metadata,
        private readonly TermDeletionService $deletion,
        private readonly BulkOperationService $bulk,
        private readonly TaxonomyCache $cache,
    ) {}

    public function terms(?string $taxonomy = null): TermBuilder
    {
        return $this->queries->terms($taxonomy);
    }

    public function publish(Term $term): Term
    {
        return $this->lifecycle->publish($term);
    }

    public function archive(Term $term): Term
    {
        return $this->lifecycle->archive($term);
    }

    public function setMeta(Term $term, string $key, mixed $value): Term
    {
        return $this->metadata->set($term, $key, $value);
    }

    public function getMeta(Term $term, string $key, mixed $default = null): mixed
    {
        return $this->metadata->get($term, $key, $default);
    }

    public function removeMeta(Term $term, string $key): Term
    {
        return $this->metadata->remove($term, $key);
    }

    /**
     * @return array<string, mixed>
     */
    public function meta(Term $term): array
    {
        return $this->metadata->all($term);
    }

    public function delete(Term $term): void
    {
        $this->deletion->delete($term);
    }

    public function restore(Term $term): void
    {
        $this->deletion->restore($term);
    }

    public function forceDelete(Term $term): void
    {
        $this->deletion->forceDelete($term);
    }

    /**
     * @param  iterable<array<string, mixed>>  $items
     * @return list<Term>
     */
    public function createMany(iterable $items, bool $atomic = false): array
    {
        return $this->bulk->createMany($items, $atomic);
    }

    /**
     * @param  iterable<Term|int|string>  $terms
     * @param  array<string, mixed>  $attributes
     * @return list<Term>
     */
    public function updateMany(iterable $terms, array $attributes, bool $atomic = false): array
    {
        return $this->bulk->updateMany($terms, $attributes, $atomic);
    }

    /**
     * @param  iterable<Term|int|string>  $terms
     */
    public function deleteMany(iterable $terms, bool $atomic = false): void
    {
        $this->bulk->deleteMany($terms, $atomic);
    }

    /**
     * @param  iterable<Term|int|string>  $terms
     */
    public function restoreMany(iterable $terms, bool $atomic = false): void
    {
        $this->bulk->restoreMany($terms, $atomic);
    }

    /**
     * @param  iterable<Term|int|string>  $terms
     * @return list<Term>
     */
    public function publishMany(iterable $terms, bool $atomic = false): array
    {
        return $this->bulk->publishMany($terms, $atomic);
    }

    /**
     * @param  iterable<Term|int|string>  $terms
     * @return list<Term>
     */
    public function archiveMany(iterable $terms, bool $atomic = false): array
    {
        return $this->bulk->archiveMany($terms, $atomic);
    }

    /**
     * @param  iterable<Term|int|string>  $terms
     */
    public function attachMany(Model $model, iterable $terms, bool $atomic = false): int
    {
        return $this->bulk->attachMany($model, $terms, $atomic);
    }

    /**
     * @param  iterable<Term|int|string>  $terms
     */
    public function detachMany(Model $model, iterable $terms, bool $atomic = false): int
    {
        return $this->bulk->detachMany($model, $terms, $atomic);
    }

    /**
     * @param  list<int|string>  $orderedIds
     */
    public function reorder(string $taxonomy, string $language, int|string|null $parentId, array $orderedIds): void
    {
        $this->bulk->reorder($taxonomy, $language, $parentId, $orderedIds);
    }

    public function clearTaxonomyCache(string $taxonomy): void
    {
        $this->cache->clearTaxonomy($taxonomy);
    }

    public function clearCache(): void
    {
        $this->cache->clear();
    }
}
