<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Exceptions\TaxonomyNotFoundException;
use SohrabAzinfar\Taxonomy\Support\TaxonomyRegistry;

function registry(): TaxonomyRegistry
{
    return app(TaxonomyRegistry::class);
}

it('resolves approved defaults when taxonomy options are omitted', function () {
    config()->set('taxonomy.taxonomies.plain', []);

    $definition = registry()->find('plain');

    expect($definition->languages)->toBe(['en'])
        ->and($definition->generatesSlug)->toBeTrue()
        ->and($definition->uniqueName)->toBeFalse()
        ->and($definition->uniqueSlug)->toBeTrue();
});

it('throws for an unknown taxonomy identifier', function () {
    registry()->find('missing');
})->throws(TaxonomyNotFoundException::class, 'missing');

it('inherits every global language for the wildcard', function () {
    config()->set('taxonomy.languages', ['en', 'fa']);
    config()->set('taxonomy.taxonomies.category.languages', ['*']);

    $definition = registry()->find('category');

    expect($definition->languages)->toBe(['en', 'fa'])
        ->and($definition->allowsLanguage('en'))->toBeTrue()
        ->and($definition->allowsLanguage('fa'))->toBeTrue()
        ->and($definition->allowsLanguage('de'))->toBeFalse();
});

it('restricts languages to the configured subset', function () {
    config()->set('taxonomy.languages', ['en', 'fa']);
    config()->set('taxonomy.taxonomies.category.languages', ['fa']);

    $definition = registry()->find('category');

    expect($definition->languages)->toBe(['fa'])
        ->and($definition->allowsLanguage('fa'))->toBeTrue()
        ->and($definition->allowsLanguage('en'))->toBeFalse();
});

it('reads explicit slug and uniqueness flags', function () {
    config()->set('taxonomy.taxonomies.strict', [
        'slug' => ['generate' => false],
        'unique' => ['name' => true, 'slug' => false],
    ]);

    $definition = registry()->find('strict');

    expect($definition->generatesSlug)->toBeFalse()
        ->and($definition->uniqueName)->toBeTrue()
        ->and($definition->uniqueSlug)->toBeFalse();
});

it('exposes the configured default language', function () {
    expect(registry()->defaultLanguage())->toBe('en');
});
