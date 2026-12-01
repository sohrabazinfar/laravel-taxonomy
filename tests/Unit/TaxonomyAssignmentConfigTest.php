<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Exceptions\InvalidConfigurationException;
use SohrabAzinfar\Taxonomy\Support\TaxonomyDefinition;
use SohrabAzinfar\Taxonomy\Support\TaxonomyRegistry;
use SohrabAzinfar\Taxonomy\Tests\Support\Models\Post;
use SohrabAzinfar\Taxonomy\Tests\Support\Models\Video;

function assignmentRegistry(): TaxonomyRegistry
{
    return app(TaxonomyRegistry::class);
}

it('defaults to multiple assignment with no model restriction', function () {
    config()->set('taxonomy.taxonomies.plain', []);

    $definition = assignmentRegistry()->find('plain');

    expect($definition->assignment)->toBe('multiple')
        ->and($definition->isSingleAssignment())->toBeFalse()
        ->and($definition->models)->toBe([])
        ->and($definition->allowsModel(Post::class))->toBeTrue()
        ->and($definition->allowsModel(Video::class))->toBeTrue();
});

it('reads a single assignment mode and model allowlist', function () {
    config()->set('taxonomy.taxonomies.strict', [
        'assignment' => 'single',
        'models' => [Post::class],
    ]);

    $definition = assignmentRegistry()->find('strict');

    expect($definition->assignment)->toBe('single')
        ->and($definition->isSingleAssignment())->toBeTrue()
        ->and($definition->models)->toBe([Post::class])
        ->and($definition->allowsModel(Post::class))->toBeTrue()
        ->and($definition->allowsModel(Video::class))->toBeFalse();
});

it('rejects an unsupported assignment mode', function () {
    config()->set('taxonomy.taxonomies.broken', ['assignment' => 'many']);

    assignmentRegistry()->find('broken');
})->throws(InvalidConfigurationException::class, 'expected one of [single, multiple]');

it('rejects a non-array model allowlist', function () {
    config()->set('taxonomy.taxonomies.broken', ['models' => Post::class]);

    assignmentRegistry()->find('broken');
})->throws(InvalidConfigurationException::class, 'expected a list of model class names');

it('ignores non-string model entries defensively', function () {
    config()->set('taxonomy.taxonomies.partial', ['models' => [Post::class, 123, null]]);

    $definition = assignmentRegistry()->find('partial');

    expect($definition->models)->toBe([Post::class]);
});

it('exposes the assignment definition as a readonly value object', function () {
    $definition = new TaxonomyDefinition(
        identifier: 'category',
        languages: ['en'],
        generatesSlug: true,
        uniqueName: false,
        uniqueSlug: true,
        hierarchical: false,
        deletionChildren: 'restrict',
        assignment: 'single',
        models: [],
    );

    expect($definition->isSingleAssignment())->toBeTrue()
        ->and($definition->allowsModel(Post::class))->toBeTrue();
});
