<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use SohrabAzinfar\Taxonomy\Exceptions\CircularHierarchyException;
use SohrabAzinfar\Taxonomy\Exceptions\HierarchyNotSupportedException;
use SohrabAzinfar\Taxonomy\Exceptions\InvalidParentException;
use SohrabAzinfar\Taxonomy\Models\Term;

it('moves a term to the root level', function () {
    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $child = termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->getKey()]));

    $moved = hierarchyService()->move($child, null);

    expect($moved->parent_id)->toBeNull()
        ->and($moved->position)->toBe(1)
        ->and(hierarchyService()->roots('category', 'en')->pluck('id')->all())
        ->toBe([$root->getKey(), $child->getKey()]);
});

it('moves a term under another parent and renumbers both groups', function () {
    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first', 'parent_id' => $root->getKey()]));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second', 'parent_id' => $root->getKey()]));
    $target = termService()->create(termPayload(['name' => 'Target', 'slug' => 'target']));

    hierarchyService()->move($second, $target);

    expect($second->fresh()?->parent_id)->toBe($target->getKey())
        ->and($second->fresh()?->position)->toBe(0)
        ->and($first->fresh()?->position)->toBe(0);
});

it('rejects making a term its own parent', function () {
    $term = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));

    hierarchyService()->move($term, $term);
})->throws(CircularHierarchyException::class, 'cannot be its own parent');

it('rejects moving a term under its own descendant', function () {
    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $child = termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->getKey()]));

    hierarchyService()->move($root, $child);
})->throws(CircularHierarchyException::class, 'own descendants');

it('rejects a parent from another taxonomy', function () {
    config()->set('taxonomy.taxonomies.tag', ['hierarchical' => true, 'languages' => ['*']]);

    $category = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $tag = termService()->create(termPayload(['taxonomy' => 'tag', 'name' => 'Tag', 'slug' => 'tag']));

    hierarchyService()->move($category, $tag);
})->throws(InvalidParentException::class, 'same taxonomy and language');

it('rejects a parent from another language', function () {
    config()->set('taxonomy.languages', ['en', 'fa']);
    config()->set('taxonomy.taxonomies.category.languages', ['*']);

    $english = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root', 'language' => 'en']));
    $persian = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root', 'language' => 'fa']));

    hierarchyService()->move($persian, $english);
})->throws(InvalidParentException::class, 'same taxonomy and language');

it('rejects a soft deleted parent when moving', function () {
    $parent = termService()->create(termPayload(['name' => 'Parent', 'slug' => 'parent']));
    $term = termService()->create(termPayload(['name' => 'Term', 'slug' => 'term']));

    $parent->delete();

    hierarchyService()->move($term, $parent);
})->throws(InvalidParentException::class, 'soft deleted');

it('rejects a soft deleted parent on creation', function () {
    $parent = termService()->create(termPayload(['name' => 'Parent', 'slug' => 'parent']));
    $parent->delete();

    termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $parent->getKey()]));
})->throws(InvalidParentException::class, 'soft deleted');

it('rejects moving within a flat taxonomy', function () {
    config()->set('taxonomy.taxonomies.tag', ['hierarchical' => false, 'languages' => ['*']]);

    $term = termService()->create(termPayload(['taxonomy' => 'tag', 'name' => 'Tag', 'slug' => 'tag']));

    hierarchyService()->move($term, null);
})->throws(HierarchyNotSupportedException::class, 'does not support hierarchy');

it('rolls back a move when a sibling update fails', function () {
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    $shouldFail = true;

    Event::listen('eloquent.saving: '.Term::class, function (Term $term) use (&$shouldFail): void {
        if ($shouldFail && $term->slug === 'second') {
            $shouldFail = false;

            throw new RuntimeException('forced failure');
        }
    });

    expect(fn () => hierarchyService()->move($first, null, 1))->toThrow(RuntimeException::class, 'forced failure');

    expect($first->fresh()?->position)->toBe(0)
        ->and($second->fresh()?->position)->toBe(1);
});
