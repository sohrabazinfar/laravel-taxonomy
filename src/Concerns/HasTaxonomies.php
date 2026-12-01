<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphPivot;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\Services\AssignmentService;

trait HasTaxonomies
{
    /**
     * @return MorphToMany<Term, Model, MorphPivot, 'pivot'>
     */
    public function terms(): MorphToMany
    {
        return app(AssignmentService::class)->terms($this);
    }

    /**
     * @return MorphToMany<Term, Model, MorphPivot, 'pivot'>
     */
    public function termsOf(string $taxonomy): MorphToMany
    {
        return app(AssignmentService::class)->termsOf($this, $taxonomy);
    }

    public function attachTerm(Term $term): bool
    {
        return app(AssignmentService::class)->attach($this, $term);
    }

    public function detachTerm(Term $term): bool
    {
        return app(AssignmentService::class)->detach($this, $term);
    }

    /**
     * @param  iterable<Term>  $terms
     */
    public function syncTerms(iterable $terms): void
    {
        app(AssignmentService::class)->sync($this, $terms);
    }

    /**
     * @param  iterable<Term>  $terms
     */
    public function syncTermsOf(string $taxonomy, iterable $terms): void
    {
        app(AssignmentService::class)->syncOf($this, $taxonomy, $terms);
    }

    public function hasTerm(Term $term): bool
    {
        return app(AssignmentService::class)->has($this, $term);
    }
}
