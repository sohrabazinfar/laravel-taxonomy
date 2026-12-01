<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use SohrabAzinfar\Taxonomy\Exceptions\InvalidParentException;
use SohrabAzinfar\Taxonomy\Models\Term;

/**
 * @param  list<Term>  $terms
 */
function assignPivotRows(array $terms): void
{
    foreach ($terms as $term) {
        DB::table('termables')->insert([
            'term_id' => $term->getKey(),
            'termable_type' => 'App\\Models\\Post',
            'termable_id' => 1,
        ]);
    }
}

it('restricts deletion while an active child exists', function () {
    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->getKey()]));

    deletionService()->delete($root);
})->throws(InvalidParentException::class, 'still has child terms');

it('restricts deletion while a soft deleted child still references the term', function () {
    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $child = termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->getKey()]));

    $child->delete();

    deletionService()->delete($root);
})->throws(InvalidParentException::class, 'still has child terms');

it('restricts force deletion while children exist', function () {
    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->getKey()]));

    deletionService()->forceDelete($root);
})->throws(InvalidParentException::class, 'still has child terms');

it('deletes a leaf term under the restrict policy', function () {
    $term = termService()->create(termPayload(['name' => 'Leaf', 'slug' => 'leaf']));

    deletionService()->delete($term);

    expect(Term::query()->find($term->getKey()))->toBeNull()
        ->and(Term::withTrashed()->find($term->getKey())?->trashed())->toBeTrue();
});

it('promotes children to the deleted term parent', function () {
    config()->set('taxonomy.taxonomies.category.deletion.children', 'promote');

    $grandparent = termService()->create(termPayload(['name' => 'Grandparent', 'slug' => 'grandparent']));
    $parent = termService()->create(termPayload(['name' => 'Parent', 'slug' => 'parent', 'parent_id' => $grandparent->getKey()]));
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first', 'parent_id' => $parent->getKey()]));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second', 'parent_id' => $parent->getKey()]));

    deletionService()->delete($parent);

    expect(Term::query()->find($parent->getKey()))->toBeNull()
        ->and($first->fresh()?->parent_id)->toBe($grandparent->getKey())
        ->and($second->fresh()?->parent_id)->toBe($grandparent->getKey())
        ->and($first->fresh()?->trashed())->toBeFalse()
        ->and($second->fresh()?->trashed())->toBeFalse();
});

it('promotes soft deleted children without removing their assignments', function () {
    config()->set('taxonomy.taxonomies.category.deletion.children', 'promote');

    $grandparent = termService()->create(termPayload(['name' => 'Grandparent', 'slug' => 'grandparent']));
    $parent = termService()->create(termPayload(['name' => 'Parent', 'slug' => 'parent', 'parent_id' => $grandparent->getKey()]));
    $child = termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $parent->getKey()]));

    assignPivotRows([$child]);
    $child->delete();

    deletionService()->delete($parent);

    $fresh = Term::withTrashed()->find($child->getKey());

    expect($fresh?->parent_id)->toBe($grandparent->getKey())
        ->and($fresh?->trashed())->toBeTrue()
        ->and(DB::table('termables')->where('term_id', $child->getKey())->count())->toBe(1);
});

it('soft deletes the whole subtree under the cascade policy', function () {
    config()->set('taxonomy.taxonomies.category.deletion.children', 'cascade');

    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $child = termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->getKey()]));
    $grandchild = termService()->create(termPayload(['name' => 'Grandchild', 'slug' => 'grandchild', 'parent_id' => $child->getKey()]));

    assignPivotRows([$root, $child, $grandchild]);

    $grandchild->delete();

    deletionService()->delete($root);

    expect(Term::query()->find($root->getKey()))->toBeNull()
        ->and(Term::withTrashed()->find($child->getKey())?->trashed())->toBeTrue()
        ->and(Term::withTrashed()->find($grandchild->getKey())?->trashed())->toBeTrue()
        ->and(DB::table('termables')->count())->toBe(0);
});

it('force deletes the whole subtree including soft deleted descendants', function () {
    config()->set('taxonomy.taxonomies.category.deletion.children', 'cascade');

    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $child = termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->getKey()]));
    $grandchild = termService()->create(termPayload(['name' => 'Grandchild', 'slug' => 'grandchild', 'parent_id' => $child->getKey()]));

    assignPivotRows([$root, $child, $grandchild]);

    $child->delete();

    deletionService()->forceDelete($root);

    expect(Term::withTrashed()->count())->toBe(0)
        ->and(DB::table('termables')->count())->toBe(0);
});

it('restores only the requested term', function () {
    config()->set('taxonomy.taxonomies.category.deletion.children', 'cascade');

    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $child = termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->getKey()]));

    deletionService()->delete($root);

    expect(Term::query()->find($root->getKey()))->toBeNull()
        ->and(Term::query()->find($child->getKey()))->toBeNull();

    deletionService()->restore($child);

    expect($child->fresh()?->trashed())->toBeFalse()
        ->and(Term::withTrashed()->find($root->getKey())?->trashed())->toBeTrue();
});

it('rolls back a promote when a child update fails', function () {
    config()->set('taxonomy.taxonomies.category.deletion.children', 'promote');

    $parent = termService()->create(termPayload(['name' => 'Parent', 'slug' => 'parent']));
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first', 'parent_id' => $parent->getKey()]));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second', 'parent_id' => $parent->getKey()]));

    $shouldFail = true;

    Event::listen('eloquent.saving: '.Term::class, function (Term $term) use (&$shouldFail): void {
        if ($shouldFail && $term->slug === 'second') {
            $shouldFail = false;

            throw new RuntimeException('forced failure');
        }
    });

    expect(fn () => deletionService()->delete($parent))->toThrow(RuntimeException::class, 'forced failure');

    expect($parent->fresh()?->trashed())->toBeFalse()
        ->and($first->fresh()?->parent_id)->toBe($parent->getKey())
        ->and($second->fresh()?->parent_id)->toBe($parent->getKey());
});
