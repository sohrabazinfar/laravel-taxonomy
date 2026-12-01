<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Support\TaxonomyRegistry;

function hierarchyRegistry(): TaxonomyRegistry
{
    return app(TaxonomyRegistry::class);
}

it('resolves hierarchy defaults', function () {
    config()->set('taxonomy.taxonomies.plain', []);

    $definition = hierarchyRegistry()->find('plain');

    expect($definition->hierarchical)->toBeFalse()
        ->and($definition->deletionChildren)->toBe('restrict');
});

it('reads the hierarchical flag and deletion policy', function () {
    config()->set('taxonomy.taxonomies.branch', [
        'hierarchical' => true,
        'deletion' => ['children' => 'cascade'],
    ]);

    $definition = hierarchyRegistry()->find('branch');

    expect($definition->hierarchical)->toBeTrue()
        ->and($definition->deletionChildren)->toBe('cascade');
});
