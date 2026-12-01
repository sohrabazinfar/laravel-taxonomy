<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Facades;

use Illuminate\Support\Facades\Facade;
use SohrabAzinfar\Taxonomy\Builders\TermBuilder;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\Services\TaxonomyManager;

/**
 * @method static TermBuilder terms(string|null $taxonomy = null)
 * @method static Term publish(Term $term)
 * @method static Term archive(Term $term)
 * @method static Term setMeta(Term $term, string $key, mixed $value)
 * @method static mixed getMeta(Term $term, string $key, mixed $default = null)
 * @method static Term removeMeta(Term $term, string $key)
 * @method static array<string, mixed> meta(Term $term)
 * @method static void delete(Term $term)
 * @method static void restore(Term $term)
 * @method static void forceDelete(Term $term)
 * @method static array<int, Term> createMany(iterable<array<string, mixed>> $items, bool $atomic = false)
 * @method static array<int, Term> updateMany(iterable<Term|int|string> $terms, array<string, mixed> $attributes, bool $atomic = false)
 * @method static void deleteMany(iterable<Term|int|string> $terms, bool $atomic = false)
 * @method static void restoreMany(iterable<Term|int|string> $terms, bool $atomic = false)
 * @method static array<int, Term> publishMany(iterable<Term|int|string> $terms, bool $atomic = false)
 * @method static array<int, Term> archiveMany(iterable<Term|int|string> $terms, bool $atomic = false)
 * @method static int attachMany(\Illuminate\Database\Eloquent\Model $model, iterable<Term|int|string> $terms, bool $atomic = false)
 * @method static int detachMany(\Illuminate\Database\Eloquent\Model $model, iterable<Term|int|string> $terms, bool $atomic = false)
 * @method static void reorder(string $taxonomy, string $language, int|string|null $parentId, array<int, int|string> $orderedIds)
 * @method static void clearTaxonomyCache(string $taxonomy)
 * @method static void clearCache()
 *
 * @see TaxonomyManager
 */
final class Taxonomy extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return TaxonomyManager::class;
    }
}
