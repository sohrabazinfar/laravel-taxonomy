<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Exceptions\HierarchyNotSupportedException;
use SohrabAzinfar\Taxonomy\Models\Term;

/**
 * @return array<string, Term>
 */
function hierarchyTree(): array
{
    $rootA = termService()->create(termPayload(['name' => 'Root A', 'slug' => 'root-a']));
    $rootB = termService()->create(termPayload(['name' => 'Root B', 'slug' => 'root-b']));
    $a1 = termService()->create(termPayload(['name' => 'A1', 'slug' => 'a1', 'parent_id' => $rootA->getKey()]));
    $a2 = termService()->create(termPayload(['name' => 'A2', 'slug' => 'a2', 'parent_id' => $rootA->getKey()]));
    $a1a = termService()->create(termPayload(['name' => 'A1a', 'slug' => 'a1a', 'parent_id' => $a1->getKey()]));

    return compact('rootA', 'rootB', 'a1', 'a2', 'a1a');
}

it('returns roots ordered by position', function () {
    ['rootA' => $rootA, 'rootB' => $rootB] = hierarchyTree();

    $roots = hierarchyService()->roots('category', 'en');

    expect($roots->pluck('id')->all())->toBe([$rootA->getKey(), $rootB->getKey()]);
});

it('returns direct children ordered by position', function () {
    ['rootA' => $rootA, 'a1' => $a1, 'a2' => $a2] = hierarchyTree();

    $children = hierarchyService()->childrenOf($rootA);

    expect($children->pluck('id')->all())->toBe([$a1->getKey(), $a2->getKey()]);
});

it('returns ancestors from root to parent', function () {
    ['rootA' => $rootA, 'a1' => $a1, 'a1a' => $a1a] = hierarchyTree();

    expect(hierarchyService()->ancestors($a1a)->pluck('id')->all())->toBe([$rootA->getKey(), $a1->getKey()]);
});

it('returns descendants in depth first order', function () {
    ['rootA' => $rootA, 'a1' => $a1, 'a2' => $a2, 'a1a' => $a1a] = hierarchyTree();

    expect(hierarchyService()->descendants($rootA)->pluck('id')->all())
        ->toBe([$a1->getKey(), $a1a->getKey(), $a2->getKey()]);
});

it('returns breadcrumbs including the term itself', function () {
    ['rootA' => $rootA, 'a1' => $a1, 'a1a' => $a1a] = hierarchyTree();

    expect(hierarchyService()->breadcrumbs($a1a)->pluck('id')->all())
        ->toBe([$rootA->getKey(), $a1->getKey(), $a1a->getKey()]);
});

it('reports depth with roots at zero', function () {
    ['rootA' => $rootA, 'a1' => $a1, 'a1a' => $a1a] = hierarchyTree();

    expect(hierarchyService()->depth($rootA))->toBe(0)
        ->and(hierarchyService()->depth($a1))->toBe(1)
        ->and(hierarchyService()->depth($a1a))->toBe(2);
});

it('resolves a soft deleted parent through the parent relation', function () {
    $parent = termService()->create(termPayload(['name' => 'Parent', 'slug' => 'parent']));
    $child = termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $parent->getKey()]));

    $parent->delete();

    $resolved = $child->parent()->first();

    expect($resolved)->not->toBeNull()
        ->and($resolved?->getKey())->toBe($parent->getKey())
        ->and($resolved?->trashed())->toBeTrue();
});

it('excludes soft deleted terms from children and descendants', function () {
    ['rootA' => $rootA, 'a1' => $a1, 'a2' => $a2, 'a1a' => $a1a] = hierarchyTree();

    $a1->delete();

    expect(hierarchyService()->childrenOf($rootA)->pluck('id')->all())->toBe([$a2->getKey()])
        ->and(hierarchyService()->descendants($rootA)->pluck('id')->all())->toBe([$a1a->getKey(), $a2->getKey()]);
});

it('isolates terms by language', function () {
    config()->set('taxonomy.languages', ['en', 'fa']);
    config()->set('taxonomy.taxonomies.category.languages', ['*']);

    $english = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root', 'language' => 'en']));
    $persian = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root', 'language' => 'fa']));

    expect(hierarchyService()->roots('category', 'en')->pluck('id')->all())->toBe([$english->getKey()])
        ->and(hierarchyService()->roots('category', 'fa')->pluck('id')->all())->toBe([$persian->getKey()]);
});

it('rejects hierarchy queries for a flat taxonomy', function () {
    config()->set('taxonomy.taxonomies.tag', ['hierarchical' => false, 'languages' => ['*']]);

    $term = termService()->create(termPayload(['taxonomy' => 'tag', 'name' => 'Tag', 'slug' => 'tag']));

    hierarchyService()->roots('tag', 'en');
})->throws(HierarchyNotSupportedException::class, 'does not support hierarchy');

it('rejects a parent for a flat taxonomy on creation', function () {
    config()->set('taxonomy.taxonomies.tag', ['hierarchical' => false, 'languages' => ['*']]);

    $parent = termService()->create(termPayload(['taxonomy' => 'tag', 'name' => 'Parent', 'slug' => 'parent']));

    termService()->create(termPayload(['taxonomy' => 'tag', 'name' => 'Child', 'slug' => 'child', 'parent_id' => $parent->getKey()]));
})->throws(HierarchyNotSupportedException::class, 'does not support hierarchy');
