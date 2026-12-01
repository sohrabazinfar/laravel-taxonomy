<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Builders;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Grammars\SQLiteGrammar;
use SohrabAzinfar\Taxonomy\Enums\TermStatus;
use SohrabAzinfar\Taxonomy\Exceptions\InvalidQueryException;
use SohrabAzinfar\Taxonomy\Exceptions\InvalidTermException;
use SohrabAzinfar\Taxonomy\Exceptions\TermNotFoundException;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\Services\TermHierarchyService;
use SohrabAzinfar\Taxonomy\Support\TaxonomyRegistry;

/**
 * Eloquent-compatible query builder for Terms.
 *
 * General filters leave ordering untouched; only tree helpers impose their
 * documented ordering. All Term results are native Eloquent models, so global
 * scopes, SoftDeletes, and pagination behave normally.
 *
 * @extends Builder<Term>
 */
final class TermBuilder extends Builder
{
    private ?string $taxonomyContext = null;

    private ?string $languageContext = null;

    public function whereTaxonomy(string $taxonomy): static
    {
        $this->registry()->find($taxonomy);

        $this->taxonomyContext = $taxonomy;
        $this->where($this->getModel()->qualifyColumn('taxonomy'), $taxonomy);

        return $this;
    }

    public function whereLanguage(string $language): static
    {
        $this->languageContext = $language;
        $this->where($this->getModel()->qualifyColumn('language'), $language);

        return $this;
    }

    public function whereStatus(TermStatus|string $status): static
    {
        $value = $status instanceof TermStatus ? $status->value : $status;

        if (! in_array($value, TermStatus::values(), true)) {
            throw InvalidTermException::withErrors([
                'status' => [sprintf('The status [%s] is not supported.', $value)],
            ]);
        }

        $this->where($this->getModel()->qualifyColumn('status'), $value);

        return $this;
    }

    public function published(): static
    {
        return $this->whereStatus(TermStatus::Published);
    }

    public function draft(): static
    {
        return $this->whereStatus(TermStatus::Draft);
    }

    public function archived(): static
    {
        return $this->whereStatus(TermStatus::Archived);
    }

    public function whereName(string $name): static
    {
        $this->where($this->getModel()->qualifyColumn('name'), $name);

        return $this;
    }

    public function whereSlug(string $slug): static
    {
        $this->where($this->getModel()->qualifyColumn('slug'), $slug);

        return $this;
    }

    public function whereParent(Term|int|string|null $parent): static
    {
        $column = $this->getModel()->qualifyColumn('parent_id');

        if ($parent === null) {
            $this->whereNull($column);

            return $this;
        }

        $this->where($column, $parent instanceof Term ? $parent->getKey() : $parent);

        return $this;
    }

    public function whereMeta(string $key, mixed $value): static
    {
        $this->assertMetaKey($key);
        $this->assertMetaValue($value);

        $column = $this->getModel()->qualifyColumn('meta').'->'.$key;

        if ($value === null) {
            $this->whereNull($column);

            return $this;
        }

        if (is_float($value)) {
            $this->whereFloatMeta($column, $value);

            return $this;
        }

        $this->where($column, $value);

        return $this;
    }

    public function roots(): static
    {
        if ($this->taxonomyContext === null) {
            throw InvalidQueryException::missingTaxonomyContext('roots');
        }

        $this->hierarchy()->assertHierarchical($this->taxonomyContext);

        $this->whereNull($this->getModel()->qualifyColumn('parent_id'))
            ->orderBy($this->getModel()->qualifyColumn('position'))
            ->orderBy($this->getModel()->qualifyColumn('id'));

        return $this;
    }

    public function childrenOf(Term|int|string $term): static
    {
        $target = $this->resolveTerm($term);
        $this->assertTreeScope($target, 'childrenOf');

        $this->hierarchy()->assertHierarchical($target->taxonomy);

        $this->scopeToTree($target)
            ->where($this->getModel()->qualifyColumn('parent_id'), $target->getKey())
            ->orderBy($this->getModel()->qualifyColumn('position'))
            ->orderBy($this->getModel()->qualifyColumn('id'));

        return $this;
    }

    public function ancestorsOf(Term|int|string $term): static
    {
        $target = $this->resolveTerm($term);
        $this->assertTreeScope($target, 'ancestorsOf');

        $this->hierarchy()->assertHierarchical($target->taxonomy);

        $ids = $this->hierarchy()->ancestors($target)
            ->map(static fn (Term $ancestor): int => (int) $ancestor->getKey())
            ->all();

        return $this->scopeToTree($target)->applyTraversalOrder($ids);
    }

    public function descendantsOf(Term|int|string $term): static
    {
        $target = $this->resolveTerm($term);
        $this->assertTreeScope($target, 'descendantsOf');

        $this->hierarchy()->assertHierarchical($target->taxonomy);

        $ids = $this->hierarchy()->descendants($target)
            ->map(static fn (Term $descendant): int => (int) $descendant->getKey())
            ->all();

        return $this->scopeToTree($target)->applyTraversalOrder($ids);
    }

    public function ordered(): static
    {
        $this->orderBy($this->getModel()->qualifyColumn('position'))
            ->orderBy($this->getModel()->qualifyColumn('id'));

        return $this;
    }

    private function scopeToTree(Term $target): static
    {
        $this->taxonomyContext = $target->taxonomy;
        $this->languageContext = $target->language;

        $this->where($this->getModel()->qualifyColumn('taxonomy'), $target->taxonomy)
            ->where($this->getModel()->qualifyColumn('language'), $target->language);

        return $this;
    }

    private function assertTreeScope(Term $target, string $method): void
    {
        if ($this->taxonomyContext !== null && $this->taxonomyContext !== $target->taxonomy) {
            throw InvalidQueryException::taxonomyMismatch($method, $this->taxonomyContext, $target->taxonomy);
        }

        if ($this->languageContext !== null && $this->languageContext !== $target->language) {
            throw InvalidQueryException::languageMismatch($method, $this->languageContext, $target->language);
        }
    }

    /**
     * Order rows by the traversal order, binding identifiers safely.
     *
     * @param  list<int>  $ids
     */
    private function applyTraversalOrder(array $ids): static
    {
        if ($ids === []) {
            $this->whereRaw('1 = 0');

            return $this;
        }

        $column = $this->getModel()->qualifyColumn('id');

        $this->whereIn($column, $ids);

        $cases = implode(' ', array_fill(0, count($ids), 'WHEN ? THEN ?'));
        $bindings = [];

        foreach ($ids as $index => $id) {
            $bindings[] = $id;
            $bindings[] = $index;
        }

        $this->orderByRaw('CASE '.$column.' '.$cases.' END ASC', $bindings);

        return $this;
    }

    private function assertMetaKey(string $key): void
    {
        if (trim($key) === '' || strpbrk($key, '.[]') !== false || str_contains($key, '->')) {
            throw InvalidQueryException::invalidMetaKey($key);
        }
    }

    private function whereFloatMeta(string $column, float $value): void
    {
        $grammar = $this->getQuery()->getGrammar();

        if ($grammar instanceof SQLiteGrammar) {
            $wrapped = $grammar->wrap($column);

            $this->whereRaw('CAST('.$wrapped.' AS REAL) = CAST(? AS REAL)', [(string) $value]);

            return;
        }

        $this->where($column, $value);
    }

    private function assertMetaValue(mixed $value): void
    {
        if ($value === null || is_string($value) || is_int($value)) {
            return;
        }

        if (is_float($value)) {
            if (is_nan($value) || is_infinite($value)) {
                throw InvalidQueryException::unsupportedMetaValue('non-finite float');
            }

            return;
        }

        throw InvalidQueryException::unsupportedMetaValue(get_debug_type($value));
    }

    private function resolveTerm(Term|int|string $term): Term
    {
        if ($term instanceof Term) {
            return $term;
        }

        $resolved = Term::withTrashed()->whereKey($term)->first();

        if ($resolved === null) {
            throw TermNotFoundException::forIdentifier($term);
        }

        return $resolved;
    }

    private function registry(): TaxonomyRegistry
    {
        return app(TaxonomyRegistry::class);
    }

    private function hierarchy(): TermHierarchyService
    {
        return app(TermHierarchyService::class);
    }
}
