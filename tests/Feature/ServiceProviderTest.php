<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\TaxonomyServiceProvider;

it('merges the package configuration', function () {
    expect(config('taxonomy.default_language'))->toBe('en')
        ->and(config('taxonomy.languages'))->toBe(['en'])
        ->and(config('taxonomy.taxonomies.category.hierarchical'))->toBeTrue();
});

it('registers the provider for package discovery', function () {
    $composer = json_decode((string) file_get_contents(__DIR__.'/../../composer.json'), true, 512, JSON_THROW_ON_ERROR);

    expect($composer)->toBeArray();

    $providers = data_get($composer, 'extra.laravel.providers');

    expect($providers)->toBeArray()->toContain(TaxonomyServiceProvider::class);
});

it('exposes the configuration publish mapping', function () {
    $paths = TaxonomyServiceProvider::pathsToPublish(TaxonomyServiceProvider::class, 'taxonomy-config');

    expect($paths)->not->toBeEmpty()
        ->and(array_map('realpath', array_keys($paths)))
        ->toContain(realpath(__DIR__.'/../../config/taxonomy.php'))
        ->and(array_values($paths))->each->toEndWith('taxonomy.php');
});

it('exposes the approved configuration schema', function () {
    expect(config('taxonomy'))->toHaveKeys(['default_language', 'languages', 'taxonomies', 'cache'])
        ->and(config('taxonomy.taxonomies.category'))->toHaveKeys([
            'hierarchical',
            'assignment',
            'models',
            'languages',
            'slug',
            'unique',
            'deletion',
        ])
        ->and(config('taxonomy.taxonomies.category.slug'))->toHaveKeys(['generate'])
        ->and(config('taxonomy.taxonomies.category.unique'))->toHaveKeys(['name', 'slug'])
        ->and(config('taxonomy.taxonomies.category.deletion'))->toHaveKeys(['children'])
        ->and(config('taxonomy.taxonomies.category.languages'))->toBe(['*'])
        ->and(config('taxonomy.cache'))->toBe(['enabled' => false, 'ttl' => 3600]);
});

it('merges the media configuration', function () {
    expect(config('taxonomy-media.collections.images.mime_types'))->toContain('image/png')
        ->and(config('taxonomy-media.collections.images.conversions'))->toBe([])
        ->and(config('taxonomy-media.collections.images.disk'))->toBeNull()
        ->and(config('taxonomy-media.collections.attachments.conversions'))->toBe([]);
});

it('exposes the media configuration publish mapping', function () {
    $paths = TaxonomyServiceProvider::pathsToPublish(TaxonomyServiceProvider::class, 'taxonomy-media-config');

    expect($paths)->not->toBeEmpty()
        ->and(array_map('realpath', array_keys($paths)))
        ->toContain(realpath(__DIR__.'/../../config/taxonomy-media.php'))
        ->and(array_values($paths))->each->toEndWith('taxonomy-media.php');
});
