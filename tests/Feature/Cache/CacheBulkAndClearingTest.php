<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Enums\TermStatus;
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;
use SohrabAzinfar\Taxonomy\Models\Term;

it('invalidates cached hierarchy reads through bulk operations', function () {
    enableTaxonomyCache();

    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    expect(hierarchyService()->roots('category', 'en'))->toHaveCount(2);

    bulkService()->updateMany([$first], ['name' => 'Renamed']);

    expect(hierarchyService()->roots('category', 'en')->pluck('name')->all())->toBe(['Renamed', 'Second']);

    bulkService()->publishMany([$first]);

    expect(hierarchyService()->roots('category', 'en')->first()?->status)->toBe(TermStatus::Published);

    bulkService()->deleteMany([$first, $second]);

    expect(hierarchyService()->roots('category', 'en'))->toHaveCount(0);
});

it('invalidates cached ordering through the bulk reorder', function () {
    enableTaxonomyCache();

    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    expect(hierarchyService()->roots('category', 'en')->pluck('id')->all())
        ->toBe([$first->getKey(), $second->getKey()]);

    Taxonomy::reorder('category', 'en', null, [$second->getKey(), $first->getKey()]);

    expect(hierarchyService()->roots('category', 'en')->pluck('id')->all())
        ->toBe([$second->getKey(), $first->getKey()]);
});

it('invalidates cached hierarchy reads through createMany', function () {
    enableTaxonomyCache();

    expect(hierarchyService()->roots('category', 'en'))->toHaveCount(0);

    bulkService()->createMany([
        termPayload(['name' => 'First', 'slug' => 'first']),
        termPayload(['name' => 'Second', 'slug' => 'second']),
    ]);

    expect(hierarchyService()->roots('category', 'en')->pluck('name')->all())->toBe(['First', 'Second']);
});

it('invalidates cached hierarchy reads through restoreMany', function () {
    enableTaxonomyCache();

    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $child = termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->getKey()]));

    deletionService()->delete($child);

    expect(hierarchyService()->childrenOf($root))->toHaveCount(0);

    bulkService()->restoreMany([$child]);

    expect(hierarchyService()->childrenOf($root)->pluck('id')->all())->toBe([$child->getKey()]);
});

it('invalidates cached hierarchy reads through archiveMany', function () {
    enableTaxonomyCache();

    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));

    expect(hierarchyService()->roots('category', 'en')->first()?->status)->toBe(TermStatus::Draft);

    bulkService()->archiveMany([$root]);

    expect(hierarchyService()->roots('category', 'en')->first()?->status)->toBe(TermStatus::Archived);
});

it('clears only one taxonomy cache', function () {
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
    Term::query()->whereKey($tag->getKey())->update(['name' => 'Bypassed tag']);

    Taxonomy::clearTaxonomyCache('category');

    expect(hierarchyService()->roots('category', 'en')->first()?->name)->toBe('Bypassed category')
        ->and(hierarchyService()->roots('tag', 'en')->first()?->name)->toBe('Tag root');
});

it('clears every taxonomy cache', function () {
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
    Term::query()->whereKey($tag->getKey())->update(['name' => 'Bypassed tag']);

    Taxonomy::clearCache();

    expect(hierarchyService()->roots('category', 'en')->first()?->name)->toBe('Bypassed category')
        ->and(hierarchyService()->roots('tag', 'en')->first()?->name)->toBe('Bypassed tag');
});
