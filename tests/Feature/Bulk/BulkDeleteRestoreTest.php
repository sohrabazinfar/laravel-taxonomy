<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Events\TermDeleted;
use SohrabAzinfar\Taxonomy\Exceptions\InvalidParentException;
use SohrabAzinfar\Taxonomy\Exceptions\TermNotFoundException;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\Tests\Support\Models\Post;

/**
 * @param  ArrayObject<int, object>  $events
 * @return list<int|string>
 */
function deletedTermIds(ArrayObject $events): array
{
    $ids = [];

    foreach ($events as $event) {
        /** @var TermDeleted $event */
        $ids[] = $event->term->getKey();
    }

    return $ids;
}

it('soft deletes many terms', function () {
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    bulkService()->deleteMany([$first, $second]);

    expect(Term::query()->count())->toBe(0)
        ->and(Term::withTrashed()->count())->toBe(2)
        ->and(Term::withTrashed()->find($first->getKey())?->trashed())->toBeTrue()
        ->and(Term::withTrashed()->find($second->getKey())?->trashed())->toBeTrue();
});

it('restores only the listed terms without recreating assignments', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    $post->attachTerm($first);
    bulkService()->deleteMany([$first, $second]);

    bulkService()->restoreMany([$first]);

    expect(Term::query()->find($first->getKey()))->not->toBeNull()
        ->and(Term::query()->find($second->getKey()))->toBeNull()
        ->and($post->hasTerm($first))->toBeFalse()
        ->and($post->terms()->count())->toBe(0);
});

it('cascades a parent first batch and emits one event per requested term', function () {
    config()->set('taxonomy.taxonomies.category.deletion.children', 'cascade');

    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $child = termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->getKey()]));

    $deleted = recordTaxonomyEvents([TermDeleted::class]);

    bulkService()->deleteMany([$root, $child]);

    expect($deleted)->toHaveCount(2)
        ->and(deletedTermIds($deleted))->toBe([$root->getKey(), $child->getKey()])
        ->and(Term::query()->count())->toBe(0)
        ->and(Term::withTrashed()->count())->toBe(2);
});

it('cascades a child first batch and emits one event per requested term', function () {
    config()->set('taxonomy.taxonomies.category.deletion.children', 'cascade');

    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $child = termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->getKey()]));

    $deleted = recordTaxonomyEvents([TermDeleted::class]);

    bulkService()->deleteMany([$child, $root]);

    expect($deleted)->toHaveCount(2)
        ->and(deletedTermIds($deleted))->toBe([$child->getKey(), $root->getKey()])
        ->and(Term::query()->count())->toBe(0)
        ->and(Term::withTrashed()->count())->toBe(2);
});

it('treats an already soft deleted term as an idempotent no-op', function () {
    $term = termService()->create(termPayload());

    deletionService()->delete($term);

    $deletedAt = Term::withTrashed()->find($term->getKey())?->getRawOriginal('deleted_at');

    $deleted = recordTaxonomyEvents([TermDeleted::class]);

    bulkService()->deleteMany([$term]);

    expect($deleted)->toHaveCount(0)
        ->and(Term::withTrashed()->find($term->getKey())?->getRawOriginal('deleted_at'))->toBe($deletedAt)
        ->and(Term::withTrashed()->find($term->getKey())?->trashed())->toBeTrue();
});

it('treats a soft deleted identifier as an idempotent no-op', function () {
    $term = termService()->create(termPayload());

    deletionService()->delete($term);

    $deletedAt = Term::withTrashed()->find($term->getKey())?->getRawOriginal('deleted_at');

    $deleted = recordTaxonomyEvents([TermDeleted::class]);

    bulkService()->deleteMany([$term->getKey()]);

    expect($deleted)->toHaveCount(0)
        ->and(Term::withTrashed()->find($term->getKey())?->getRawOriginal('deleted_at'))->toBe($deletedAt)
        ->and(Term::withTrashed()->find($term->getKey())?->trashed())->toBeTrue();
});

it('does not emit duplicate events for a repeated identifier', function () {
    $term = termService()->create(termPayload());

    $deleted = recordTaxonomyEvents([TermDeleted::class]);

    bulkService()->deleteMany([$term, $term->getKey(), (string) $term->getKey()]);

    expect($deleted)->toHaveCount(1);
});

it('deletes a child then fails on its parent in a restrict batch', function () {
    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $child = termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->getKey()]));

    $deleted = recordTaxonomyEvents([TermDeleted::class]);

    expect(fn () => bulkService()->deleteMany([$child, $root]))
        ->toThrow(InvalidParentException::class);

    expect(Term::query()->find($child->getKey()))->toBeNull()
        ->and(Term::query()->find($root->getKey()))->not->toBeNull()
        ->and($deleted)->toHaveCount(1)
        ->and(deletedTermIds($deleted))->toBe([$child->getKey()]);
});

it('fails immediately on the parent in a restrict batch ordered parent first', function () {
    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $child = termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->getKey()]));

    $deleted = recordTaxonomyEvents([TermDeleted::class]);

    expect(fn () => bulkService()->deleteMany([$root, $child]))
        ->toThrow(InvalidParentException::class);

    expect(Term::query()->count())->toBe(2)
        ->and($deleted)->toHaveCount(0);
});

it('rolls back a restrict batch and suppresses events in atomic mode', function () {
    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $child = termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->getKey()]));

    $deleted = recordTaxonomyEvents([TermDeleted::class]);

    expect(fn () => bulkService()->deleteMany([$child, $root], atomic: true))
        ->toThrow(InvalidParentException::class);

    expect(Term::query()->count())->toBe(2)
        ->and($deleted)->toHaveCount(0);
});

it('rejects a missing identifier before mutating anything', function () {
    $term = termService()->create(termPayload());

    expect(fn () => bulkService()->deleteMany([$term, 999999]))
        ->toThrow(TermNotFoundException::class);

    expect(Term::query()->find($term->getKey()))->not->toBeNull();
});
