<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Builders\TermBuilder;
use SohrabAzinfar\Taxonomy\Exceptions\TaxonomyNotFoundException;
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\Services\TaxonomyManager;

it('resolves the facade to the taxonomy manager', function () {
    expect(Taxonomy::getFacadeRoot())->toBeInstanceOf(TaxonomyManager::class);
});

it('returns the custom Term builder', function () {
    expect(Taxonomy::terms())->toBeInstanceOf(TermBuilder::class)
        ->and(Term::query())->toBeInstanceOf(TermBuilder::class);
});

it('supports the documented fluent query', function () {
    config()->set('taxonomy.languages', ['en', 'fa']);

    termService()->create(termPayload([
        'language' => 'fa',
        'name' => 'News',
        'slug' => 'news',
        'status' => 'published',
    ]));

    termService()->create(termPayload([
        'language' => 'fa',
        'name' => 'Other',
        'slug' => 'other',
        'status' => 'draft',
    ]));

    $results = Taxonomy::terms('category')
        ->whereLanguage('fa')
        ->published()
        ->roots()
        ->orderBy('position')
        ->get();

    expect($results)->toHaveCount(1)
        ->and($results->first())->toBeInstanceOf(Term::class)
        ->and($results->first()?->name)->toBe('News');
});

it('scopes the query to a taxonomy', function () {
    config()->set('taxonomy.taxonomies.tag', []);

    termService()->create(termPayload());
    termService()->create(termPayload(['taxonomy' => 'tag', 'name' => 'Tag', 'slug' => 'tag']));

    expect(Taxonomy::terms('category')->get())->toHaveCount(1)
        ->and(Taxonomy::terms('tag')->get())->toHaveCount(1)
        ->and(Taxonomy::terms()->get())->toHaveCount(2);
});

it('rejects an unknown taxonomy through the facade', function () {
    Taxonomy::terms('missing')->get();
})->throws(TaxonomyNotFoundException::class, 'missing');
