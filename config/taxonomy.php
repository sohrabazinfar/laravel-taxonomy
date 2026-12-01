<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Global Languages
    |--------------------------------------------------------------------------
    |
    | Every language configured here has a fully independent Term collection
    | and hierarchy. Taxonomy Types may inherit all of these languages or
    | restrict themselves to a subset. If no language is supplied when a
    | Term is created, the default language below is used.
    |
    */

    'default_language' => 'en',

    'languages' => [
        'en',
    ],

    /*
    |--------------------------------------------------------------------------
    | Taxonomy Types
    |--------------------------------------------------------------------------
    |
    | Taxonomy Types are defined only here and are never stored in the
    | database. Each key is the identifier used to reference the type.
    |
    | - hierarchical:  enable the single-parent adjacency-list tree.
    | - assignment:    "single" or "multiple" Term assignment per model.
    | - models:        allowed model classes; empty means all eligible models.
    | - languages:     ["*"] to inherit all global languages, or a subset.
    | - slug.generate: generate a slug from the name when none is supplied.
    | - unique.name:   enforce name uniqueness within taxonomy + language.
    | - unique.slug:   enforce slug uniqueness within taxonomy + language.
    | - deletion.children: "restrict", "cascade", or "promote".
    |
    */

    'taxonomies' => [

        'category' => [
            'hierarchical' => true,
            'assignment' => 'multiple',
            'models' => [],
            'languages' => ['*'],
            'slug' => [
                'generate' => true,
            ],
            'unique' => [
                'name' => false,
                'slug' => true,
            ],
            'deletion' => [
                'children' => 'restrict',
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    |
    | Cache is disabled by default and uses the application's default cache
    | store when enabled. The database always remains the source of truth.
    |
    */

    'cache' => [
        'enabled' => false,
        'ttl' => 3600,
    ],

];
