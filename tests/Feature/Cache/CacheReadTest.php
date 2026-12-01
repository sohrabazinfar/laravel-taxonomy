<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use SohrabAzinfar\Taxonomy\Models\Term;

it('bypasses the cache entirely when caching is disabled', function () {
    disableTaxonomyCache();

    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));

    expect(hierarchyService()->roots('category', 'en')->first()?->name)->toBe('Root');

    Term::query()->whereKey($root->getKey())->update(['name' => 'Bypassed']);

    expect(hierarchyService()->roots('category', 'en')->first()?->name)->toBe('Bypassed');
});

it('serves cached hierarchy reads after a direct write', function () {
    enableTaxonomyCache();

    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));

    expect(hierarchyService()->roots('category', 'en')->first()?->name)->toBe('Root');

    Term::query()->whereKey($root->getKey())->update(['name' => 'Bypassed']);

    expect(hierarchyService()->roots('category', 'en')->first()?->name)->toBe('Root');
});

it('respects the configured ttl', function () {
    enableTaxonomyCache(1);

    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));

    expect(hierarchyService()->roots('category', 'en')->first()?->name)->toBe('Root');

    Term::query()->whereKey($root->getKey())->update(['name' => 'Bypassed']);

    expect(hierarchyService()->roots('category', 'en')->first()?->name)->toBe('Root');

    $original = Carbon::getTestNow();
    Carbon::setTestNow(now()->addSeconds(2));

    try {
        expect(hierarchyService()->roots('category', 'en')->first()?->name)->toBe('Bypassed');
    } finally {
        Carbon::setTestNow($original);
    }
});

it('does not cache when the ttl is zero', function () {
    enableTaxonomyCache(0);

    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));

    expect(hierarchyService()->roots('category', 'en')->first()?->name)->toBe('Root');

    Term::query()->whereKey($root->getKey())->update(['name' => 'Bypassed']);

    expect(hierarchyService()->roots('category', 'en')->first()?->name)->toBe('Bypassed');
});

it('distinguishes a cached null parent from a cache miss', function () {
    enableTaxonomyCache();

    $child = new Term;
    $child->forceFill([
        'id' => 900001,
        'taxonomy' => 'category',
        'language' => 'en',
        'parent_id' => 900002,
    ]);

    expect(hierarchyService()->parentOf($child))->toBeNull();

    DB::table('terms')->insert([
        'id' => 900002,
        'taxonomy' => 'category',
        'language' => 'en',
        'name' => 'Late parent',
        'slug' => 'late-parent',
        'status' => 'draft',
        'position' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(Term::withTrashed()->whereKey(900002)->exists())->toBeTrue()
        ->and(hierarchyService()->parentOf($child))->toBeNull();
});

it('caches a resolved parent model', function () {
    enableTaxonomyCache();

    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $child = termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->getKey()]));

    expect(hierarchyService()->parentOf($child)?->name)->toBe('Root');

    Term::query()->whereKey($root->getKey())->update(['name' => 'Bypassed']);

    expect(hierarchyService()->parentOf($child)?->name)->toBe('Root');
});

it('isolates cached hierarchy reads by taxonomy', function () {
    config()->set('taxonomy.taxonomies.tag', ['hierarchical' => true, 'languages' => ['*']]);
    enableTaxonomyCache();

    $category = termService()->create(termPayload(['name' => 'Category root', 'slug' => 'category-root']));
    $tag = termService()->create(termPayload([
        'taxonomy' => 'tag',
        'name' => 'Tag root',
        'slug' => 'tag-root',
    ]));

    expect(hierarchyService()->roots('category', 'en'))->toHaveCount(1)
        ->and(hierarchyService()->roots('tag', 'en'))->toHaveCount(1);

    Term::query()->whereKey($category->getKey())->update(['name' => 'Bypassed category']);

    termService()->create(termPayload([
        'taxonomy' => 'tag',
        'name' => 'Tag second',
        'slug' => 'tag-second',
    ]));

    expect(hierarchyService()->roots('tag', 'en'))->toHaveCount(2)
        ->and(hierarchyService()->roots('category', 'en')->first()?->name)->toBe('Category root');
});

it('isolates cached hierarchy reads by language', function () {
    config()->set('taxonomy.languages', ['en', 'fa']);
    config()->set('taxonomy.taxonomies.category.languages', ['*']);
    enableTaxonomyCache();

    $english = termService()->create(termPayload(['name' => 'English root', 'slug' => 'english-root']));

    expect(hierarchyService()->roots('category', 'en'))->toHaveCount(1);

    $persian = termService()->create(termPayload([
        'language' => 'fa',
        'name' => 'Persian root',
        'slug' => 'persian-root',
    ]));

    expect(hierarchyService()->roots('category', 'fa'))->toHaveCount(1);

    Term::query()->whereKey($english->getKey())->update(['name' => 'Bypassed english']);

    termService()->create(termPayload([
        'language' => 'fa',
        'name' => 'Persian second',
        'slug' => 'persian-second',
    ]));

    expect(hierarchyService()->roots('category', 'fa'))->toHaveCount(2)
        ->and(hierarchyService()->roots('category', 'en')->first()?->name)->toBe('English root');
});
