<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Services;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use SohrabAzinfar\Taxonomy\Events\TermDeleted;
use SohrabAzinfar\Taxonomy\Events\TermDeleting;
use SohrabAzinfar\Taxonomy\Exceptions\InvalidParentException;
use SohrabAzinfar\Taxonomy\Exceptions\OperationVetoedException;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\Support\TaxonomyCache;
use SohrabAzinfar\Taxonomy\Support\TaxonomyRegistry;

final class TermDeletionService
{
    public function __construct(
        private readonly TaxonomyRegistry $registry,
        private readonly TermHierarchyService $hierarchy,
        private readonly Dispatcher $events,
        private readonly TaxonomyCache $cache,
    ) {}

    public function delete(Term $term): void
    {
        if ($term->trashed()) {
            return;
        }

        $deleting = new TermDeleting($term);
        $this->events->dispatch($deleting);

        if ($deleting->isCancelled()) {
            throw OperationVetoedException::forOperation('delete', $term->getKey());
        }

        DB::transaction(function () use ($term): void {
            $policy = $this->policy($term);
            $children = $this->directChildren($term);

            if ($policy === 'restrict' && $children->isNotEmpty()) {
                throw InvalidParentException::childrenExist($term->getKey());
            }

            if ($policy === 'promote') {
                $this->promote($term, $children);
            }

            if ($policy === 'cascade') {
                $ids = array_keys($this->hierarchy->subtreeDepthMap($term));

                Term::query()->whereIn('id', $ids)->update(['deleted_at' => now()]);
                $this->deleteAssignments($ids);

                return;
            }

            $term->delete();
            $this->deleteAssignments([(int) $term->getKey()]);
        });

        $term->refresh();

        $this->cache->invalidate($term->taxonomy, $term->language);

        $this->events->dispatch(new TermDeleted($term));
    }

    public function forceDelete(Term $term): void
    {
        $deleting = new TermDeleting($term, true);
        $this->events->dispatch($deleting);

        if ($deleting->isCancelled()) {
            throw OperationVetoedException::forOperation('force delete', $term->getKey());
        }

        DB::transaction(function () use ($term): void {
            $policy = $this->policy($term);
            $children = $this->directChildren($term);

            if ($policy === 'restrict' && $children->isNotEmpty()) {
                throw InvalidParentException::childrenExist($term->getKey());
            }

            if ($policy === 'promote') {
                $this->promote($term, $children);
            }

            if ($policy === 'cascade') {
                $depths = $this->hierarchy->subtreeDepthMap($term);

                $this->deleteAssignments(array_keys($depths));

                arsort($depths);

                foreach (array_keys($depths) as $id) {
                    Term::withTrashed()->whereKey($id)->forceDelete();
                }

                return;
            }

            $this->deleteAssignments([(int) $term->getKey()]);
            $term->forceDelete();
        });

        $this->cache->invalidate($term->taxonomy, $term->language);

        $this->events->dispatch(new TermDeleted($term, true));
    }

    public function restore(Term $term): void
    {
        $wasTrashed = $term->trashed();

        $term->restore();

        if ($wasTrashed) {
            $this->cache->invalidate($term->taxonomy, $term->language);
        }
    }

    private function policy(Term $term): string
    {
        return $this->registry->find($term->taxonomy)->deletionChildren;
    }

    /**
     * @return Collection<int, Term>
     */
    private function directChildren(Term $term): Collection
    {
        return Term::withTrashed()
            ->where('parent_id', $term->getKey())
            ->orderBy('position')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  Collection<int, Term>  $children
     */
    private function promote(Term $term, Collection $children): void
    {
        $newParentId = $term->parent_id;
        $position = $this->hierarchy->nextPosition($term->taxonomy, $term->language, $newParentId);

        foreach ($children as $child) {
            $child->parent_id = $newParentId;
            $child->position = $position;
            $child->save();

            $position++;
        }
    }

    /**
     * @param  list<int|string>  $ids
     */
    private function deleteAssignments(array $ids): void
    {
        if ($ids === []) {
            return;
        }

        DB::table('termables')->whereIn('term_id', $ids)->delete();
    }
}
