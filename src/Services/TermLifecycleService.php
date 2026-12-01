<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Services;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use SohrabAzinfar\Taxonomy\Enums\TermStatus;
use SohrabAzinfar\Taxonomy\Events\StatusChanged;
use SohrabAzinfar\Taxonomy\Exceptions\TermNotFoundException;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\Support\TaxonomyCache;

final class TermLifecycleService
{
    public function __construct(
        private readonly Dispatcher $events,
        private readonly TaxonomyCache $cache,
    ) {}

    public function publish(Term $term): Term
    {
        return $this->transition($term, static function (Term $locked): void {
            $locked->status = TermStatus::Published;

            if ($locked->published_at === null) {
                $locked->published_at = now();
            }

            $locked->archived_at = null;
        });
    }

    public function archive(Term $term): Term
    {
        return $this->transition($term, static function (Term $locked): void {
            $locked->status = TermStatus::Archived;

            if ($locked->archived_at === null) {
                $locked->archived_at = now();
            }
        });
    }

    /**
     * @param  callable(Term): void  $apply
     */
    private function transition(Term $term, callable $apply): Term
    {
        $previousStatus = null;

        $result = DB::transaction(function () use ($term, $apply, &$previousStatus): Term {
            $locked = Term::withTrashed()->whereKey($term->getKey())->lockForUpdate()->first();

            if ($locked === null) {
                throw TermNotFoundException::forIdentifier($term->getKey());
            }

            $previousStatus = $locked->status;
            $apply($locked);
            $locked->save();

            $term->setRawAttributes($locked->getAttributes(), true);

            return $term;
        });

        if ($previousStatus !== null && $previousStatus !== $result->status) {
            $this->cache->invalidate($result->taxonomy, $result->language);

            $this->events->dispatch(new StatusChanged($result, $previousStatus, $result->status));
        }

        return $result;
    }
}
