<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Services;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphPivot;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use SohrabAzinfar\Taxonomy\Contracts\HasTaxonomiesContract;
use SohrabAzinfar\Taxonomy\Events\TermAttached;
use SohrabAzinfar\Taxonomy\Events\TermDetached;
use SohrabAzinfar\Taxonomy\Exceptions\AssignmentNotAllowedException;
use SohrabAzinfar\Taxonomy\Exceptions\SingleAssignmentViolationException;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\Support\TaxonomyDefinition;
use SohrabAzinfar\Taxonomy\Support\TaxonomyRegistry;

final class AssignmentService
{
    private const PIVOT = 'termables';

    public function __construct(
        private readonly TaxonomyRegistry $registry,
        private readonly Dispatcher $events,
    ) {}

    /**
     * @return MorphToMany<Term, Model, MorphPivot, 'pivot'>
     */
    public function terms(Model $model): MorphToMany
    {
        $this->assertEligible($model);

        return $model->morphToMany(Term::class, 'termable');
    }

    /**
     * @return MorphToMany<Term, Model, MorphPivot, 'pivot'>
     */
    public function termsOf(Model $model, string $taxonomy): MorphToMany
    {
        $this->assertEligible($model);
        $this->registry->find($taxonomy);

        return $model->morphToMany(Term::class, 'termable')->where('taxonomy', $taxonomy);
    }

    public function attach(Model $model, Term $term): bool
    {
        $this->assertEligible($model);

        $definition = $this->registry->find($term->taxonomy);
        $this->assertAllowed($definition, $model);
        $this->assertAssignable($term);

        $attached = DB::transaction(function () use ($model, $term, $definition): bool {
            if ($definition->isSingleAssignment()) {
                $this->lockModel($model);
            }

            if ($this->pivotExists($model, $term)) {
                return false;
            }

            if ($definition->isSingleAssignment() && $this->hasTermOfTaxonomy($model, $definition->identifier)) {
                throw SingleAssignmentViolationException::forModel($model::class, $definition->identifier);
            }

            try {
                DB::table(self::PIVOT)->insert([
                    'term_id' => $term->getKey(),
                    'termable_type' => $model->getMorphClass(),
                    'termable_id' => $model->getKey(),
                ]);
            } catch (QueryException $exception) {
                if ($this->isUniqueViolation($exception)) {
                    return false;
                }

                throw $exception;
            }

            return true;
        });

        if ($attached) {
            $this->events->dispatch(new TermAttached($term, $model));
        }

        return $attached;
    }

    public function detach(Model $model, Term $term): bool
    {
        $this->assertEligible($model);

        $detached = DB::transaction(function () use ($model, $term): bool {
            $deleted = DB::table(self::PIVOT)
                ->where('term_id', $term->getKey())
                ->where('termable_type', $model->getMorphClass())
                ->where('termable_id', $model->getKey())
                ->delete();

            return $deleted > 0;
        });

        if ($detached) {
            $this->events->dispatch(new TermDetached($term, $model));
        }

        return $detached;
    }

    /**
     * @param  iterable<Term>  $terms
     */
    public function sync(Model $model, iterable $terms): void
    {
        $this->assertEligible($model);

        $groups = $this->groupByTaxonomy($terms);

        if ($groups === []) {
            return;
        }

        $this->validateGroups($model, $groups);

        $this->dispatchAssignmentEvents($this->applyGroups($model, $groups));
    }

    /**
     * @param  iterable<Term>  $terms
     */
    public function syncOf(Model $model, string $taxonomy, iterable $terms): void
    {
        $this->assertEligible($model);

        $definition = $this->registry->find($taxonomy);

        $group = [];

        foreach ($terms as $term) {
            if ($term->taxonomy !== $taxonomy) {
                throw AssignmentNotAllowedException::taxonomyMismatch($term->getKey(), $taxonomy);
            }

            $group[(int) $term->getKey()] = $term;
        }

        $this->validateGroups($model, [$definition->identifier => $group]);

        $this->dispatchAssignmentEvents($this->applyGroups($model, [$definition->identifier => $group]));
    }

    public function has(Model $model, Term $term): bool
    {
        $this->assertEligible($model);

        return DB::table(self::PIVOT)
            ->join('terms', 'terms.id', '=', self::PIVOT.'.term_id')
            ->where(self::PIVOT.'.term_id', $term->getKey())
            ->where(self::PIVOT.'.termable_type', $model->getMorphClass())
            ->where(self::PIVOT.'.termable_id', $model->getKey())
            ->whereNull('terms.deleted_at')
            ->exists();
    }

    private function assertEligible(Model $model): void
    {
        if (! $model instanceof HasTaxonomiesContract) {
            throw AssignmentNotAllowedException::ineligibleModel($model::class);
        }
    }

    private function assertAllowed(TaxonomyDefinition $definition, Model $model): void
    {
        if (! $definition->allowsModel($model::class)) {
            throw AssignmentNotAllowedException::modelNotAllowed($model::class, $definition->identifier);
        }
    }

    private function assertAssignable(Term $term): void
    {
        if ($term->trashed()) {
            throw AssignmentNotAllowedException::trashedTerm($term->getKey());
        }
    }

    /**
     * @param  iterable<Term>  $terms
     * @return array<string, array<int, Term>>
     */
    private function groupByTaxonomy(iterable $terms): array
    {
        $groups = [];

        foreach ($terms as $term) {
            $groups[$term->taxonomy][(int) $term->getKey()] = $term;
        }

        return $groups;
    }

    /**
     * @param  array<string, array<int, Term>>  $groups
     */
    private function validateGroups(Model $model, array $groups): void
    {
        foreach ($groups as $taxonomy => $group) {
            $definition = $this->registry->find($taxonomy);

            $this->assertAllowed($definition, $model);

            if ($definition->isSingleAssignment() && count($group) > 1) {
                throw SingleAssignmentViolationException::forModel($model::class, $taxonomy);
            }

            foreach ($group as $term) {
                $this->assertAssignable($term);
            }
        }
    }

    /**
     * @param  array<string, array<int, Term>>  $groups
     * @return list<TermAttached|TermDetached>
     */
    private function applyGroups(Model $model, array $groups): array
    {
        return DB::transaction(function () use ($model, $groups): array {
            foreach (array_keys($groups) as $taxonomy) {
                $definition = $this->registry->find($taxonomy);

                if ($definition->isSingleAssignment()) {
                    $this->lockModel($model);

                    break;
                }
            }

            /** @var list<TermAttached|TermDetached> $events */
            $events = [];

            foreach ($groups as $taxonomy => $group) {
                $targetIds = array_map(static fn (Term $term): int => (int) $term->getKey(), array_values($group));

                $currentIds = $this->currentIdsForTaxonomy($model, $taxonomy);

                $toRemove = array_values(array_diff($currentIds, $targetIds));
                $toAdd = array_values(array_diff($targetIds, $currentIds));

                if ($toRemove !== []) {
                    DB::table(self::PIVOT)
                        ->where('termable_type', $model->getMorphClass())
                        ->where('termable_id', $model->getKey())
                        ->whereIn('term_id', $toRemove)
                        ->delete();

                    foreach ($toRemove as $termId) {
                        $removed = Term::withTrashed()->whereKey($termId)->first();

                        if ($removed !== null) {
                            $events[] = new TermDetached($removed, $model);
                        }
                    }
                }

                foreach ($toAdd as $termId) {
                    try {
                        DB::table(self::PIVOT)->insert([
                            'term_id' => $termId,
                            'termable_type' => $model->getMorphClass(),
                            'termable_id' => $model->getKey(),
                        ]);
                    } catch (QueryException $exception) {
                        if ($this->isUniqueViolation($exception)) {
                            continue;
                        }

                        throw $exception;
                    }

                    $added = $group[$termId] ?? null;

                    if ($added !== null) {
                        $events[] = new TermAttached($added, $model);
                    }
                }
            }

            return $events;
        });
    }

    /**
     * @param  list<TermAttached|TermDetached>  $events
     */
    private function dispatchAssignmentEvents(array $events): void
    {
        foreach ($events as $event) {
            $this->events->dispatch($event);
        }
    }

    private function lockModel(Model $model): void
    {
        $key = $model->getKey();

        if (! is_int($key) && ! is_string($key)) {
            throw AssignmentNotAllowedException::unsavedModel($model::class);
        }

        $locked = $model->newQuery()
            ->whereKey($key)
            ->lockForUpdate()
            ->first();

        if ($locked === null) {
            throw AssignmentNotAllowedException::unlockableModel($model::class, $key);
        }
    }

    private function pivotExists(Model $model, Term $term): bool
    {
        return DB::table(self::PIVOT)
            ->where('term_id', $term->getKey())
            ->where('termable_type', $model->getMorphClass())
            ->where('termable_id', $model->getKey())
            ->exists();
    }

    private function hasTermOfTaxonomy(Model $model, string $taxonomy): bool
    {
        return DB::table(self::PIVOT)
            ->join('terms', 'terms.id', '=', self::PIVOT.'.term_id')
            ->where(self::PIVOT.'.termable_type', $model->getMorphClass())
            ->where(self::PIVOT.'.termable_id', $model->getKey())
            ->where('terms.taxonomy', $taxonomy)
            ->whereNull('terms.deleted_at')
            ->exists();
    }

    /**
     * @return list<int>
     */
    private function currentIdsForTaxonomy(Model $model, string $taxonomy): array
    {
        /** @var list<int> $ids */
        $ids = DB::table(self::PIVOT)
            ->join('terms', 'terms.id', '=', self::PIVOT.'.term_id')
            ->where(self::PIVOT.'.termable_type', $model->getMorphClass())
            ->where(self::PIVOT.'.termable_id', $model->getKey())
            ->where('terms.taxonomy', $taxonomy)
            ->pluck('terms.id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        return $ids;
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        $sqlState = (string) $exception->getCode();
        $driverCode = $exception->errorInfo[1] ?? null;

        if ($sqlState === '23505') {
            return true;
        }

        if ($driverCode === 1062 || $driverCode === '1062') {
            return true;
        }

        if (($driverCode === 19 || $driverCode === '19')
            && str_contains(mb_strtolower($exception->getMessage()), 'unique')) {
            return true;
        }

        return false;
    }
}
