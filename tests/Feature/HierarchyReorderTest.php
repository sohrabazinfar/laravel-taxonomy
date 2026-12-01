<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Exceptions\HierarchyNotSupportedException;
use SohrabAzinfar\Taxonomy\Exceptions\InvalidParentException;

it('reorders roots into the requested order', function () {
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));
    $third = termService()->create(termPayload(['name' => 'Third', 'slug' => 'third']));

    hierarchyService()->reorder('category', 'en', null, [$third->getKey(), $first->getKey(), $second->getKey()]);

    expect($first->fresh()?->position)->toBe(1)
        ->and($second->fresh()?->position)->toBe(2)
        ->and($third->fresh()?->position)->toBe(0);
});

it('reorders siblings under a parent', function () {
    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first', 'parent_id' => $root->getKey()]));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second', 'parent_id' => $root->getKey()]));

    hierarchyService()->reorder('category', 'en', $root->getKey(), [$second->getKey(), $first->getKey()]);

    expect(hierarchyService()->childrenOf($root)->pluck('id')->all())
        ->toBe([$second->getKey(), $first->getKey()]);
});

it('rejects an order that is not an exact permutation of the siblings', function () {
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    hierarchyService()->reorder('category', 'en', null, [$first->getKey()]);
})->throws(InvalidParentException::class, 'exactly the current sibling identifiers');

it('rejects reordering for a flat taxonomy', function () {
    config()->set('taxonomy.taxonomies.tag', ['hierarchical' => false, 'languages' => ['*']]);

    hierarchyService()->reorder('tag', 'en', null, []);
})->throws(HierarchyNotSupportedException::class, 'does not support hierarchy');
