<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Enums\TermStatus;
use SohrabAzinfar\Taxonomy\Exceptions\InvalidParentException;
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;
use SohrabAzinfar\Taxonomy\Models\Term;

it('invalidates cached roots when a term is created', function () {
    enableTaxonomyCache();

    termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));

    expect(hierarchyService()->roots('category', 'en'))->toHaveCount(1);

    termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    expect(hierarchyService()->roots('category', 'en'))->toHaveCount(2);
});

it('invalidates cached roots when a term is updated', function () {
    enableTaxonomyCache();

    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));

    expect(hierarchyService()->roots('category', 'en')->first()?->name)->toBe('Root');

    termService()->update($root, ['name' => 'Renamed']);

    expect(hierarchyService()->roots('category', 'en')->first()?->name)->toBe('Renamed');
});

it('invalidates cached roots when a term is soft deleted', function () {
    enableTaxonomyCache();

    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    expect(hierarchyService()->roots('category', 'en'))->toHaveCount(2);

    deletionService()->delete($first);

    expect(hierarchyService()->roots('category', 'en'))->toHaveCount(1);
});

it('invalidates cached children when a term is force deleted', function () {
    config()->set('taxonomy.taxonomies.category.deletion.children', 'cascade');
    enableTaxonomyCache();

    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->getKey()]));

    expect(hierarchyService()->childrenOf($root))->toHaveCount(1);

    deletionService()->forceDelete($root);

    expect(hierarchyService()->childrenOf($root))->toHaveCount(0);
});

it('invalidates cached children when a term is restored', function () {
    enableTaxonomyCache();

    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $child = termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->getKey()]));

    deletionService()->delete($child);

    expect(hierarchyService()->childrenOf($root))->toHaveCount(0);

    deletionService()->restore($child);

    expect(hierarchyService()->childrenOf($root))->toHaveCount(1);
});

it('invalidates cached descendants for a cascade delete', function () {
    config()->set('taxonomy.taxonomies.category.deletion.children', 'cascade');
    enableTaxonomyCache();

    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $child = termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->getKey()]));
    termService()->create(termPayload(['name' => 'Grandchild', 'slug' => 'grandchild', 'parent_id' => $child->getKey()]));

    expect(hierarchyService()->descendants($root))->toHaveCount(2);

    deletionService()->delete($root);

    expect(hierarchyService()->descendants($root))->toHaveCount(0)
        ->and(hierarchyService()->childrenOf($root))->toHaveCount(0);
});

it('invalidates old and new parent hierarchies when a term is moved', function () {
    enableTaxonomyCache();

    $firstParent = termService()->create(termPayload(['name' => 'First parent', 'slug' => 'first-parent']));
    $secondParent = termService()->create(termPayload(['name' => 'Second parent', 'slug' => 'second-parent']));
    $child = termService()->create(termPayload([
        'name' => 'Child',
        'slug' => 'child',
        'parent_id' => $firstParent->getKey(),
    ]));

    expect(hierarchyService()->childrenOf($firstParent))->toHaveCount(1)
        ->and(hierarchyService()->childrenOf($secondParent))->toHaveCount(0);

    hierarchyService()->move($child, $secondParent);

    expect(hierarchyService()->childrenOf($firstParent))->toHaveCount(0)
        ->and(hierarchyService()->childrenOf($secondParent))->toHaveCount(1)
        ->and(hierarchyService()->ancestors($child)->pluck('id')->all())->toBe([$secondParent->getKey()]);
});

it('invalidates cached roots when siblings are reordered', function () {
    enableTaxonomyCache();

    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    expect(hierarchyService()->roots('category', 'en')->pluck('id')->all())
        ->toBe([$first->getKey(), $second->getKey()]);

    hierarchyService()->reorder('category', 'en', null, [$second->getKey(), $first->getKey()]);

    expect(hierarchyService()->roots('category', 'en')->pluck('id')->all())
        ->toBe([$second->getKey(), $first->getKey()]);
});

it('does not invalidate cached roots for a reorder that changes nothing', function () {
    enableTaxonomyCache();

    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));

    expect(hierarchyService()->roots('category', 'en'))->toHaveCount(1);

    Term::query()->whereKey($root->getKey())->update(['name' => 'Bypassed']);

    hierarchyService()->reorder('category', 'en', null, [$root->getKey()]);

    expect(hierarchyService()->roots('category', 'en')->first()?->name)->toBe('Root');
});

it('invalidates cached roots when the status changes', function () {
    enableTaxonomyCache();

    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));

    expect(hierarchyService()->roots('category', 'en')->first()?->status)->toBe(TermStatus::Draft);

    Taxonomy::publish($root);

    expect(hierarchyService()->roots('category', 'en')->first()?->status)->toBe(TermStatus::Published);

    Taxonomy::archive($root);

    expect(hierarchyService()->roots('category', 'en')->first()?->status)->toBe(TermStatus::Archived);
});

it('does not invalidate cached roots for an idempotent publish', function () {
    enableTaxonomyCache();

    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root', 'status' => 'published']));

    expect(hierarchyService()->roots('category', 'en'))->toHaveCount(1);

    Term::query()->whereKey($root->getKey())->update(['name' => 'Bypassed']);

    Taxonomy::publish($root);

    expect(hierarchyService()->roots('category', 'en')->first()?->name)->toBe('Root');
});

it('invalidates cached roots when metadata changes', function () {
    enableTaxonomyCache();

    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));

    expect(hierarchyService()->roots('category', 'en')->first()?->meta)->toBeNull();

    Taxonomy::setMeta($root, 'color', 'blue');

    expect(hierarchyService()->roots('category', 'en')->first()?->meta)->toBe(['color' => 'blue']);

    Taxonomy::removeMeta($root, 'color');

    expect(hierarchyService()->roots('category', 'en')->first()?->meta)->toBe([]);
});

it('does not invalidate the cache when an already trashed term is deleted again', function () {
    enableTaxonomyCache();

    $trashed = termService()->create(termPayload(['name' => 'Trashed', 'slug' => 'trashed']));
    $other = termService()->create(termPayload(['name' => 'Other', 'slug' => 'other']));

    deletionService()->delete($trashed);

    $deletedAt = Term::withTrashed()->find($trashed->getKey())?->getRawOriginal('deleted_at');

    expect(hierarchyService()->roots('category', 'en'))->toHaveCount(1);

    Term::query()->whereKey($other->getKey())->update(['name' => 'Bypassed']);

    deletionService()->delete($trashed);

    expect(hierarchyService()->roots('category', 'en')->first()?->name)->toBe('Other')
        ->and(Term::withTrashed()->find($trashed->getKey())?->getRawOriginal('deleted_at'))->toBe($deletedAt);
});

it('does not invalidate the cache when an atomic bulk delete rolls back', function () {
    enableTaxonomyCache();

    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $child = termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->getKey()]));

    expect(hierarchyService()->roots('category', 'en'))->toHaveCount(1);

    Term::query()->whereKey($root->getKey())->update(['name' => 'Bypassed']);

    expect(fn () => bulkService()->deleteMany([$child, $root], atomic: true))
        ->toThrow(InvalidParentException::class);

    expect(hierarchyService()->roots('category', 'en')->first()?->name)->toBe('Root')
        ->and(Term::query()->count())->toBe(2);
});
