<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Contracts;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphPivot;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use SohrabAzinfar\Taxonomy\Models\Term;

interface HasTaxonomiesContract
{
    /**
     * All Terms assigned to this model.
     *
     * Read-only. Direct writes through this relation bypass assignment rules.
     *
     * @return MorphToMany<Term, Model, MorphPivot, 'pivot'>
     */
    public function terms(): MorphToMany;

    /**
     * Terms assigned to this model for one taxonomy type.
     *
     * @return MorphToMany<Term, Model, MorphPivot, 'pivot'>
     */
    public function termsOf(string $taxonomy): MorphToMany;

    /**
     * Attach a Term using the package assignment rules.
     *
     * @return bool True when a new assignment was created, false when it already existed.
     */
    public function attachTerm(Term $term): bool;

    /**
     * Detach a Term from this model.
     *
     * @return bool True when an assignment was removed.
     */
    public function detachTerm(Term $term): bool;

    /**
     * Replace assignments for every taxonomy represented in the given Terms.
     *
     * @param  iterable<Term>  $terms
     */
    public function syncTerms(iterable $terms): void;

    /**
     * Replace all assignments for one taxonomy type.
     *
     * @param  iterable<Term>  $terms
     */
    public function syncTermsOf(string $taxonomy, iterable $terms): void;

    public function hasTerm(Term $term): bool;
}
