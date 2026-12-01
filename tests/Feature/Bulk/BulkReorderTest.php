<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Events\Reordered;
use SohrabAzinfar\Taxonomy\Exceptions\HierarchyNotSupportedException;
use SohrabAzinfar\Taxonomy\Exceptions\InvalidParentException;
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;

it('reorders terms through the facade', function () {
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));
    $third = termService()->create(termPayload(['name' => 'Third', 'slug' => 'third']));

    Taxonomy::reorder('category', 'en', null, [$third->getKey(), $first->getKey(), $second->getKey()]);

    expect(hierarchyService()->roots('category', 'en')->pluck('id')->all())
        ->toBe([$third->getKey(), $first->getKey(), $second->getKey()]);
});

it('rejects an order that is not an exact sibling permutation', function () {
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    expect(fn () => Taxonomy::reorder('category', 'en', null, [$first->getKey()]))
        ->toThrow(InvalidParentException::class);
});

it('rejects reordering a flat taxonomy', function () {
    config()->set('taxonomy.taxonomies.tag', ['hierarchical' => false, 'languages' => ['*']]);

    expect(fn () => Taxonomy::reorder('tag', 'en', null, []))
        ->toThrow(HierarchyNotSupportedException::class);
});

it('emits a single reordered event and none for a no-op', function () {
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    $reordered = recordTaxonomyEvents([Reordered::class]);

    Taxonomy::reorder('category', 'en', null, [$second->getKey(), $first->getKey()]);

    expect($reordered)->toHaveCount(1);

    /** @var Reordered $event */
    $event = $reordered[0];

    expect($event->orderedIds)->toBe([$second->getKey(), $first->getKey()]);

    Taxonomy::reorder('category', 'en', null, [$second->getKey(), $first->getKey()]);

    expect($reordered)->toHaveCount(1);
});
