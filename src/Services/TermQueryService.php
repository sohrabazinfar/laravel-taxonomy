<?php

declare(strict_types=1);

namespace SohrabAzinfar\Taxonomy\Services;

use SohrabAzinfar\Taxonomy\Builders\TermBuilder;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\Support\TaxonomyRegistry;

final class TermQueryService
{
    public function __construct(private readonly TaxonomyRegistry $registry) {}

    /**
     * Start a Term query, optionally scoped and validated against a taxonomy.
     */
    public function terms(?string $taxonomy = null): TermBuilder
    {
        if ($taxonomy !== null) {
            $this->registry->find($taxonomy);
        }

        $builder = Term::query();

        if ($taxonomy !== null) {
            $builder->whereTaxonomy($taxonomy);
        }

        return $builder;
    }
}
