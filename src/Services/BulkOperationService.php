<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Services;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use SohrabAzinfar\Taxonomy\Exceptions\TermNotFoundException;
use SohrabAzinfar\Taxonomy\Models\Term;

/**
 * Orchestrates bulk operations by delegating every item to the existing
 * single-operation services.
 *
 * No domain rules live here: validation, hierarchy policies, assignment
 * constraints, transactions, and lifecycle events remain owned by the
 * individual services.
 */
final class BulkOperationService
{
    public function __construct(
        private readonly TermService $terms,
        private readonly TermDeletionService $deletion,
        private readonly TermLifecycleService $lifecycle,
        private readonly AssignmentService $assignments,
        private readonly TermHierarchyService $hierarchy,
    ) {}

    /**
     * @param  iterable<array<string, mixed>>  $items
     * @return list<Term>
     */
    public function createMany(iterable $items, bool $atomic = false): array
    {
        /** @var list<Term> $created */
        $created = $this->atomically($atomic, function () use ($items): array {
            $created = [];

            foreach ($items as $item) {
                $created[] = $this->terms->create($item);
            }

            return $created;
        });

        return $created;
    }

    /**
     * @param  iterable<Term|int|string>  $terms
     * @param  array<string, mixed>  $attributes
     * @return list<Term>
     */
    public function updateMany(iterable $terms, array $attributes, bool $atomic = false): array
    {
        $resolved = $this->resolveTerms($terms);

        /** @var list<Term> $updated */
        $updated = $this->atomically($atomic, function () use ($resolved, $attributes): array {
            $updated = [];

            foreach ($resolved as $term) {
                $updated[] = $this->terms->update($term, $attributes);
            }

            return $updated;
        });

        return $updated;
    }

    /**
     * @param  iterable<Term|int|string>  $terms
     */
    public function deleteMany(iterable $terms, bool $atomic = false): void
    {
        $resolved = $this->resolveTerms($terms);

        $this->atomically($atomic, function () use ($resolved): void {
            foreach ($resolved as $term) {
                $this->deletion->delete($term);
            }
        });
    }

    /**
     * @param  iterable<Term|int|string>  $terms
     */
    public function restoreMany(iterable $terms, bool $atomic = false): void
    {
        $resolved = $this->resolveTerms($terms);

        $this->atomically($atomic, function () use ($resolved): void {
            foreach ($resolved as $term) {
                $this->deletion->restore($term);
            }
        });
    }

    /**
     * @param  iterable<Term|int|string>  $terms
     * @return list<Term>
     */
    public function publishMany(iterable $terms, bool $atomic = false): array
    {
        $resolved = $this->resolveTerms($terms);

        /** @var list<Term> $published */
        $published = $this->atomically($atomic, function () use ($resolved): array {
            $published = [];

            foreach ($resolved as $term) {
                $published[] = $this->lifecycle->publish($term);
            }

            return $published;
        });

        return $published;
    }

    /**
     * @param  iterable<Term|int|string>  $terms
     * @return list<Term>
     */
    public function archiveMany(iterable $terms, bool $atomic = false): array
    {
        $resolved = $this->resolveTerms($terms);

        /** @var list<Term> $archived */
        $archived = $this->atomically($atomic, function () use ($resolved): array {
            $archived = [];

            foreach ($resolved as $term) {
                $archived[] = $this->lifecycle->archive($term);
            }

            return $archived;
        });

        return $archived;
    }

    /**
     * @param  iterable<Term|int|string>  $terms
     * @return int Number of newly created pivot rows.
     */
    public function attachMany(Model $model, iterable $terms, bool $atomic = false): int
    {
        $resolved = $this->resolveTerms($terms);

        /** @var int $attached */
        $attached = $this->atomically($atomic, function () use ($model, $resolved): int {
            $attached = 0;

            foreach ($resolved as $term) {
                if ($this->assignments->attach($model, $term)) {
                    $attached++;
                }
            }

            return $attached;
        });

        return $attached;
    }

    /**
     * @param  iterable<Term|int|string>  $terms
     * @return int Number of removed pivot rows.
     */
    public function detachMany(Model $model, iterable $terms, bool $atomic = false): int
    {
        $resolved = $this->resolveTerms($terms);

        /** @var int $detached */
        $detached = $this->atomically($atomic, function () use ($model, $resolved): int {
            $detached = 0;

            foreach ($resolved as $term) {
                if ($this->assignments->detach($model, $term)) {
                    $detached++;
                }
            }

            return $detached;
        });

        return $detached;
    }

    /**
     * @param  list<int|string>  $orderedIds
     */
    public function reorder(string $taxonomy, string $language, int|string|null $parentId, array $orderedIds): void
    {
        $this->hierarchy->reorder($taxonomy, $language, $parentId, $orderedIds);
    }

    /**
     * @param  Closure():mixed  $callback
     */
    private function atomically(bool $atomic, Closure $callback): mixed
    {
        if (! $atomic) {
            return $callback();
        }

        return DB::transaction($callback);
    }

    /**
     * Resolve identifiers to Terms, including soft-deleted Terms.
     *
     * Duplicate identifiers are collapsed by primary key, keeping the first
     * occurrence so each Term is processed at most once per batch.
     *
     * @param  iterable<Term|int|string>  $terms
     * @return list<Term>
     */
    private function resolveTerms(iterable $terms): array
    {
        /** @var array<string, int|string> $ordered */
        $ordered = [];
        /** @var array<string, Term> $provided */
        $provided = [];

        foreach ($terms as $term) {
            if ($term instanceof Term) {
                $key = $term->getKey();

                if (! is_int($key) && ! is_string($key)) {
                    throw TermNotFoundException::forIdentifier('(unsaved term)');
                }

                $ordered[(string) $key] = $key;
                $provided[(string) $key] ??= $term;

                continue;
            }

            $ordered[(string) $term] = $term;
        }

        /** @var list<int|string> $missing */
        $missing = [];

        foreach ($ordered as $hash => $key) {
            if (! isset($provided[$hash])) {
                $missing[] = $key;
            }
        }

        if ($missing !== []) {
            foreach (Term::withTrashed()->whereIn('id', $missing)->get() as $term) {
                $provided[(string) $term->getKey()] = $term;
            }
        }

        /** @var list<Term> $resolved */
        $resolved = [];

        foreach ($ordered as $hash => $key) {
            $term = $provided[$hash] ?? null;

            if ($term === null) {
                throw TermNotFoundException::forIdentifier($key);
            }

            $resolved[] = $term;
        }

        return $resolved;
    }
}
