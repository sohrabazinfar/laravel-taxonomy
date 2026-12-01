<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Services;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use SohrabAzinfar\Taxonomy\Events\ParentChanged;
use SohrabAzinfar\Taxonomy\Events\Reordered;
use SohrabAzinfar\Taxonomy\Exceptions\CircularHierarchyException;
use SohrabAzinfar\Taxonomy\Exceptions\HierarchyNotSupportedException;
use SohrabAzinfar\Taxonomy\Exceptions\InvalidParentException;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\Support\TaxonomyCache;
use SohrabAzinfar\Taxonomy\Support\TaxonomyDefinition;
use SohrabAzinfar\Taxonomy\Support\TaxonomyRegistry;

final class TermHierarchyService
{
    public function __construct(
        private readonly TaxonomyRegistry $registry,
        private readonly Dispatcher $events,
        private readonly TaxonomyCache $cache,
    ) {}

    public function definition(string $taxonomy): TaxonomyDefinition
    {
        return $this->registry->find($taxonomy);
    }

    public function assertHierarchical(string $taxonomy): void
    {
        if (! $this->definition($taxonomy)->hierarchical) {
            throw HierarchyNotSupportedException::forTaxonomy($taxonomy);
        }
    }

    public function parentOf(Term $term): ?Term
    {
        if ($term->parent_id === null) {
            return null;
        }

        /** @var Term|null $parent */
        $parent = $this->cache->remember(
            $term->taxonomy,
            $term->language,
            'parent:'.$term->getKey(),
            fn (): ?Term => Term::withTrashed()->whereKey($term->parent_id)->first(),
        );

        return $parent;
    }

    /**
     * @return Collection<int, Term>
     */
    public function childrenOf(Term $term): Collection
    {
        /** @var list<Term> $children */
        $children = $this->cache->remember(
            $term->taxonomy,
            $term->language,
            'children:'.$term->getKey(),
            static fn (): array => $term->children()->get()->all(),
        );

        return new Collection($children);
    }

    /**
     * @return Collection<int, Term>
     */
    public function roots(string $taxonomy, string $language): Collection
    {
        $this->assertHierarchical($taxonomy);

        /** @var list<Term> $roots */
        $roots = $this->cache->remember(
            $taxonomy,
            $language,
            'roots',
            static fn (): array => Term::query()
                ->where('taxonomy', $taxonomy)
                ->where('language', $language)
                ->whereNull('parent_id')
                ->orderBy('position')
                ->orderBy('id')
                ->get()
                ->all(),
        );

        return new Collection($roots);
    }

    /**
     * @return Collection<int, Term>
     */
    public function ancestors(Term $term): Collection
    {
        $this->assertHierarchical($term->taxonomy);

        /** @var list<Term> $ancestors */
        $ancestors = $this->cache->remember(
            $term->taxonomy,
            $term->language,
            'ancestors:'.$term->getKey(),
            fn (): array => $this->loadAncestors($term),
        );

        return new Collection($ancestors);
    }

    /**
     * @return Collection<int, Term>
     */
    public function descendants(Term $term): Collection
    {
        $this->assertHierarchical($term->taxonomy);

        /** @var list<Term> $descendants */
        $descendants = $this->cache->remember(
            $term->taxonomy,
            $term->language,
            'descendants:'.$term->getKey(),
            fn (): array => $this->loadDescendants($term),
        );

        return new Collection($descendants);
    }

    /**
     * @return Collection<int, Term>
     */
    public function breadcrumbs(Term $term): Collection
    {
        /** @var list<Term> $chain */
        $chain = $this->cache->remember(
            $term->taxonomy,
            $term->language,
            'breadcrumbs:'.$term->getKey(),
            fn (): array => $this->ancestors($term)->push($term)->values()->all(),
        );

        return new Collection($chain);
    }

    public function depth(Term $term): int
    {
        return $this->ancestors($term)->count();
    }

    public function nextPosition(string $taxonomy, string $language, int|string|null $parentId): int
    {
        $max = Term::withTrashed()
            ->where('taxonomy', $taxonomy)
            ->where('language', $language)
            ->where('parent_id', $parentId)
            ->max('position');

        return is_numeric($max) ? ((int) $max) + 1 : 0;
    }

    public function assertParentForCreate(string $taxonomy, string $language, int|string $parentId): Term
    {
        $parent = Term::withTrashed()->whereKey($parentId)->first();

        if ($parent === null) {
            throw InvalidParentException::notFound($parentId);
        }

        if ($parent->trashed()) {
            throw InvalidParentException::trashed($parentId);
        }

        if ($parent->taxonomy !== $taxonomy || $parent->language !== $language) {
            throw InvalidParentException::incompatibleScope($parentId);
        }

        return $parent;
    }

    public function move(Term $term, ?Term $parent, ?int $position = null): Term
    {
        $this->assertHierarchical($term->taxonomy);

        $oldParentId = $term->parent_id;

        $moved = DB::transaction(function () use ($term, $parent, $position): Term {
            if ($parent !== null) {
                $this->assertValidMoveParent($term, $parent);
            }

            $oldParentId = $term->parent_id;
            $newParentId = $parent?->getKey();

            $siblings = Term::query()
                ->where('taxonomy', $term->taxonomy)
                ->where('language', $term->language)
                ->where('parent_id', $newParentId)
                ->whereKeyNot($term->getKey())
                ->orderBy('position')
                ->orderBy('id')
                ->get()
                ->all();

            $index = $position === null ? count($siblings) : max(0, min($position, count($siblings)));
            array_splice($siblings, $index, 0, [$term]);

            $term->parent_id = $newParentId;
            $term->save();

            foreach ($siblings as $offset => $sibling) {
                if ($sibling->position !== $offset) {
                    $sibling->position = $offset;
                    $sibling->save();
                }
            }

            if ($oldParentId !== $newParentId) {
                $this->renumber($term->taxonomy, $term->language, $oldParentId);
            }

            return $term->refresh();
        });

        $this->cache->invalidate($moved->taxonomy, $moved->language);

        if ($oldParentId !== $moved->parent_id) {
            $this->events->dispatch(new ParentChanged($moved, $oldParentId, $moved->parent_id));
        }

        return $moved;
    }

    /**
     * @param  list<int|string>  $orderedIds
     */
    public function reorder(string $taxonomy, string $language, int|string|null $parentId, array $orderedIds): void
    {
        $this->assertHierarchical($taxonomy);

        $changed = DB::transaction(function () use ($taxonomy, $language, $parentId, $orderedIds): bool {
            $siblings = Term::query()
                ->where('taxonomy', $taxonomy)
                ->where('language', $language)
                ->where('parent_id', $parentId)
                ->orderBy('position')
                ->orderBy('id')
                ->get();

            $expected = $siblings->pluck('id')->map(static fn (mixed $id): int => (int) $id)->sort()->values()->all();
            $given = array_map(static fn (int|string $id): int => (int) $id, $orderedIds);

            $sortedGiven = $given;
            sort($sortedGiven);

            if ($sortedGiven !== $expected) {
                throw InvalidParentException::invalidOrder($expected);
            }

            /** @var array<int, Term> $byId */
            $byId = [];

            foreach ($siblings as $sibling) {
                $byId[(int) $sibling->getKey()] = $sibling;
            }

            $changed = false;

            foreach ($given as $offset => $id) {
                $sibling = $byId[$id] ?? null;

                if ($sibling === null) {
                    throw InvalidParentException::invalidOrder($expected);
                }

                if ($sibling->position !== $offset) {
                    $sibling->position = $offset;
                    $sibling->save();
                    $changed = true;
                }
            }

            return $changed;
        });

        if ($changed) {
            $this->cache->invalidate($taxonomy, $language);
            $this->events->dispatch(new Reordered($taxonomy, $language, $parentId, $orderedIds));
        }
    }

    /**
     * @return array<int, int> Term identifier to depth, including the root and soft-deleted descendants.
     */
    public function subtreeDepthMap(Term $term): array
    {
        $depths = [(int) $term->getKey() => 0];
        /** @var list<array{int, int}> $queue */
        $queue = [[(int) $term->getKey(), 0]];

        while ($queue !== []) {
            $item = array_shift($queue);
            $id = $item[0];
            $depth = $item[1];

            foreach ($this->structuralChildren($id) as $child) {
                $childId = (int) $child->getKey();

                if (isset($depths[$childId])) {
                    continue;
                }

                $depths[$childId] = $depth + 1;
                $queue[] = [$childId, $depth + 1];
            }
        }

        return $depths;
    }

    /**
     * @return list<Term>
     */
    private function loadAncestors(Term $term): array
    {
        $chain = [];
        $visited = [(int) $term->getKey() => true];
        $current = $term;

        while ($current->parent_id !== null) {
            $parent = Term::withTrashed()->whereKey($current->parent_id)->first();

            if ($parent === null) {
                break;
            }

            if (isset($visited[(int) $parent->getKey()])) {
                throw CircularHierarchyException::detected($parent->getKey());
            }

            $visited[(int) $parent->getKey()] = true;
            $chain[] = $parent;
            $current = $parent;
        }

        return array_reverse($chain);
    }

    /**
     * @return list<Term>
     */
    private function loadDescendants(Term $term): array
    {
        $result = [];
        $visited = [(int) $term->getKey() => true];
        /** @var list<Term> $stack */
        $stack = [];

        foreach ($this->structuralChildren($term->getKey())->reverse()->all() as $child) {
            $stack[] = $child;
        }

        while ($stack !== []) {
            /** @var Term $node */
            $node = array_pop($stack);

            if (isset($visited[(int) $node->getKey()])) {
                throw CircularHierarchyException::detected($node->getKey());
            }

            $visited[(int) $node->getKey()] = true;

            if (! $node->trashed()) {
                $result[] = $node;
            }

            foreach ($this->structuralChildren($node->getKey())->reverse()->all() as $child) {
                $stack[] = $child;
            }
        }

        return $result;
    }

    private function assertValidMoveParent(Term $term, Term $parent): void
    {
        if ($parent->is($term)) {
            throw CircularHierarchyException::selfParent($term->getKey());
        }

        if ($parent->taxonomy !== $term->taxonomy || $parent->language !== $term->language) {
            throw InvalidParentException::incompatibleScope($parent->getKey());
        }

        if ($parent->trashed()) {
            throw InvalidParentException::trashed($parent->getKey());
        }

        if (array_key_exists((int) $parent->getKey(), $this->subtreeDepthMap($term))) {
            throw CircularHierarchyException::descendantParent($term->getKey());
        }
    }

    private function renumber(string $taxonomy, string $language, int|string|null $parentId): void
    {
        $siblings = Term::query()
            ->where('taxonomy', $taxonomy)
            ->where('language', $language)
            ->where('parent_id', $parentId)
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        foreach ($siblings as $offset => $sibling) {
            if ($sibling->position !== $offset) {
                $sibling->position = $offset;
                $sibling->save();
            }
        }
    }

    /**
     * @return Collection<int, Term>
     */
    private function structuralChildren(int|string $parentId): Collection
    {
        return Term::withTrashed()
            ->where('parent_id', $parentId)
            ->orderBy('position')
            ->orderBy('id')
            ->get();
    }
}
