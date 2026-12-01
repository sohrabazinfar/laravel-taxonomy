<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Enums\TermStatus;
use SohrabAzinfar\Taxonomy\Events\ParentChanged;
use SohrabAzinfar\Taxonomy\Events\Reordered;
use SohrabAzinfar\Taxonomy\Events\StatusChanged;
use SohrabAzinfar\Taxonomy\Events\TermAttached;
use SohrabAzinfar\Taxonomy\Events\TermCreated;
use SohrabAzinfar\Taxonomy\Events\TermCreating;
use SohrabAzinfar\Taxonomy\Events\TermDeleted;
use SohrabAzinfar\Taxonomy\Events\TermDeleting;
use SohrabAzinfar\Taxonomy\Events\TermDetached;
use SohrabAzinfar\Taxonomy\Events\TermUpdated;
use SohrabAzinfar\Taxonomy\Events\TermUpdating;
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\Tests\Support\Models\Post;

it('dispatches creation events with resolved attributes and the created term', function () {
    $creating = recordTaxonomyEvents([TermCreating::class]);
    $created = recordTaxonomyEvents([TermCreated::class]);

    $term = termService()->create(termPayload());

    expect($creating)->toHaveCount(1)
        ->and($created)->toHaveCount(1);

    /** @var TermCreating $creatingEvent */
    $creatingEvent = $creating[0];
    /** @var TermCreated $createdEvent */
    $createdEvent = $created[0];

    expect($creatingEvent->attributes)
        ->toMatchArray([
            'taxonomy' => 'category',
            'language' => 'en',
            'name' => 'News',
            'slug' => 'news',
            'status' => 'draft',
            'position' => 0,
        ])
        ->and($createdEvent->term->is($term))->toBeTrue()
        ->and($createdEvent->term->getKey())->toBe($term->getKey());
});

it('dispatches update events and a status change when the status changes', function () {
    $term = termService()->create(termPayload());

    $updating = recordTaxonomyEvents([TermUpdating::class]);
    $updated = recordTaxonomyEvents([TermUpdated::class]);
    $status = recordTaxonomyEvents([StatusChanged::class]);

    termService()->update($term, [
        'name' => 'Updated',
        'slug' => 'updated',
        'status' => 'published',
    ]);

    expect($updating)->toHaveCount(1)
        ->and($updated)->toHaveCount(1)
        ->and($status)->toHaveCount(1);

    /** @var TermUpdating $updatingEvent */
    $updatingEvent = $updating[0];
    /** @var TermUpdated $updatedEvent */
    $updatedEvent = $updated[0];
    /** @var StatusChanged $statusEvent */
    $statusEvent = $status[0];

    expect($updatingEvent->term->getKey())->toBe($term->getKey())
        ->and($updatingEvent->attributes)->toMatchArray([
            'name' => 'Updated',
            'slug' => 'updated',
            'status' => 'published',
        ])
        ->and($updatedEvent->term->getKey())->toBe($term->getKey())
        ->and($updatedEvent->attributes)->toMatchArray([
            'name' => 'Updated',
            'slug' => 'updated',
            'status' => 'published',
        ])
        ->and($statusEvent->term->getKey())->toBe($term->getKey())
        ->and($statusEvent->oldStatus)->toBe(TermStatus::Draft)
        ->and($statusEvent->newStatus)->toBe(TermStatus::Published);
});

it('does not dispatch a status change when an update keeps the status', function () {
    $term = termService()->create(termPayload(['status' => 'published']));

    $status = recordTaxonomyEvents([StatusChanged::class]);

    termService()->update($term, ['name' => 'Renamed']);

    expect($status)->toHaveCount(0);
});

it('dispatches deletion events for a soft delete', function () {
    $term = termService()->create(termPayload());

    $deleting = recordTaxonomyEvents([TermDeleting::class]);
    $deleted = recordTaxonomyEvents([TermDeleted::class]);

    deletionService()->delete($term);

    expect($deleting)->toHaveCount(1)
        ->and($deleted)->toHaveCount(1);

    /** @var TermDeleting $deletingEvent */
    $deletingEvent = $deleting[0];
    /** @var TermDeleted $deletedEvent */
    $deletedEvent = $deleted[0];

    expect($deletingEvent->term->getKey())->toBe($term->getKey())
        ->and($deletingEvent->force)->toBeFalse()
        ->and($deletedEvent->term->getKey())->toBe($term->getKey())
        ->and($deletedEvent->force)->toBeFalse();
});

it('treats deleting an already soft deleted term as an idempotent no-op', function () {
    $term = termService()->create(termPayload());

    deletionService()->delete($term);

    $deletedAt = Term::withTrashed()->find($term->getKey())?->getRawOriginal('deleted_at');

    $deleting = recordTaxonomyEvents([TermDeleting::class]);
    $deleted = recordTaxonomyEvents([TermDeleted::class]);

    deletionService()->delete($term);

    expect($deleting)->toHaveCount(0)
        ->and($deleted)->toHaveCount(0)
        ->and(Term::withTrashed()->find($term->getKey())?->getRawOriginal('deleted_at'))->toBe($deletedAt)
        ->and($term->trashed())->toBeTrue();
});

it('dispatches deletion events for a force delete', function () {
    $term = termService()->create(termPayload());

    $deleting = recordTaxonomyEvents([TermDeleting::class]);
    $deleted = recordTaxonomyEvents([TermDeleted::class]);

    deletionService()->forceDelete($term);

    expect($deleting)->toHaveCount(1)
        ->and($deleted)->toHaveCount(1);

    /** @var TermDeleting $deletingEvent */
    $deletingEvent = $deleting[0];
    /** @var TermDeleted $deletedEvent */
    $deletedEvent = $deleted[0];

    expect($deletingEvent->force)->toBeTrue()
        ->and($deletedEvent->force)->toBeTrue();
});

it('dispatches assignment events only for real attach and detach changes', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $term = termService()->create(termPayload());

    $attached = recordTaxonomyEvents([TermAttached::class]);
    $detached = recordTaxonomyEvents([TermDetached::class]);

    expect($post->attachTerm($term))->toBeTrue()
        ->and($post->attachTerm($term))->toBeFalse()
        ->and($attached)->toHaveCount(1)
        ->and($detached)->toHaveCount(0);

    expect($post->detachTerm($term))->toBeTrue()
        ->and($post->detachTerm($term))->toBeFalse()
        ->and($attached)->toHaveCount(1)
        ->and($detached)->toHaveCount(1);

    /** @var TermAttached $attachedEvent */
    $attachedEvent = $attached[0];
    /** @var TermDetached $detachedEvent */
    $detachedEvent = $detached[0];

    expect($attachedEvent->term->is($term))->toBeTrue()
        ->and($attachedEvent->model->is($post))->toBeTrue()
        ->and($detachedEvent->term->is($term))->toBeTrue()
        ->and($detachedEvent->model->is($post))->toBeTrue();
});

it('dispatches sync events only for added and removed terms', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    $attached = recordTaxonomyEvents([TermAttached::class]);
    $detached = recordTaxonomyEvents([TermDetached::class]);

    $post->syncTerms([$first, $second]);

    expect($attached)->toHaveCount(2)
        ->and($detached)->toHaveCount(0);

    $post->syncTerms([$first]);

    expect($attached)->toHaveCount(2)
        ->and($detached)->toHaveCount(1);

    /** @var TermDetached $detachedEvent */
    $detachedEvent = $detached[0];

    expect($detachedEvent->term->getKey())->toBe($second->getKey());

    $post->syncTerms([$first]);

    expect($attached)->toHaveCount(2)
        ->and($detached)->toHaveCount(1);
});

it('dispatches a parent changed event only when the parent changes', function () {
    $firstParent = termService()->create(termPayload(['name' => 'First parent', 'slug' => 'first-parent']));
    $secondParent = termService()->create(termPayload(['name' => 'Second parent', 'slug' => 'second-parent']));
    $child = termService()->create(termPayload([
        'name' => 'Child',
        'slug' => 'child',
        'parent_id' => $firstParent->getKey(),
    ]));

    $changed = recordTaxonomyEvents([ParentChanged::class]);

    hierarchyService()->move($child, $secondParent);

    expect($changed)->toHaveCount(1);

    /** @var ParentChanged $event */
    $event = $changed[0];

    expect($event->term->getKey())->toBe($child->getKey())
        ->and($event->oldParentId)->toBe($firstParent->getKey())
        ->and($event->newParentId)->toBe($secondParent->getKey());

    hierarchyService()->move($child, $secondParent);

    expect($changed)->toHaveCount(1);
});

it('dispatches a reordered event only when the order changes', function () {
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    $reordered = recordTaxonomyEvents([Reordered::class]);

    hierarchyService()->reorder('category', 'en', null, [$second->getKey(), $first->getKey()]);

    expect($reordered)->toHaveCount(1);

    /** @var Reordered $event */
    $event = $reordered[0];

    expect($event->taxonomy)->toBe('category')
        ->and($event->language)->toBe('en')
        ->and($event->parentId)->toBeNull()
        ->and($event->orderedIds)->toBe([$second->getKey(), $first->getKey()]);

    hierarchyService()->reorder('category', 'en', null, [$second->getKey(), $first->getKey()]);

    expect($reordered)->toHaveCount(1);
});

it('dispatches status changed events only for real lifecycle transitions', function () {
    $term = termService()->create(termPayload());

    $changed = recordTaxonomyEvents([StatusChanged::class]);

    Taxonomy::publish($term);

    expect($changed)->toHaveCount(1);

    /** @var StatusChanged $published */
    $published = $changed[0];

    expect($published->oldStatus)->toBe(TermStatus::Draft)
        ->and($published->newStatus)->toBe(TermStatus::Published);

    Taxonomy::publish($term);

    expect($changed)->toHaveCount(1);

    Taxonomy::archive($term);

    expect($changed)->toHaveCount(2);

    /** @var StatusChanged $archived */
    $archived = $changed[1];

    expect($archived->oldStatus)->toBe(TermStatus::Published)
        ->and($archived->newStatus)->toBe(TermStatus::Archived);

    Taxonomy::archive($term);

    expect($changed)->toHaveCount(2);
});

it('emits exactly one term deleted event for a soft cascade', function () {
    config()->set('taxonomy.taxonomies.category.deletion.children', 'cascade');

    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $child = termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->getKey()]));
    termService()->create(termPayload(['name' => 'Grandchild', 'slug' => 'grandchild', 'parent_id' => $child->getKey()]));

    $deleted = recordTaxonomyEvents([TermDeleted::class]);

    deletionService()->delete($root);

    expect($deleted)->toHaveCount(1);

    /** @var TermDeleted $event */
    $event = $deleted[0];

    expect($event->term->getKey())->toBe($root->getKey())
        ->and($event->term->trashed())->toBeTrue()
        ->and($event->force)->toBeFalse()
        ->and(Term::withTrashed()->count())->toBe(3)
        ->and(Term::query()->count())->toBe(0);
});

it('emits exactly one term deleted event for a force cascade', function () {
    config()->set('taxonomy.taxonomies.category.deletion.children', 'cascade');

    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $child = termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->getKey()]));
    termService()->create(termPayload(['name' => 'Grandchild', 'slug' => 'grandchild', 'parent_id' => $child->getKey()]));

    $deleted = recordTaxonomyEvents([TermDeleted::class]);

    deletionService()->forceDelete($root);

    expect($deleted)->toHaveCount(1);

    /** @var TermDeleted $event */
    $event = $deleted[0];

    expect($event->term->getKey())->toBe($root->getKey())
        ->and($event->force)->toBeTrue()
        ->and(Term::withTrashed()->count())->toBe(0);
});
