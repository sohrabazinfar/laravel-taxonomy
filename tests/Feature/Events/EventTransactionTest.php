<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use SohrabAzinfar\Taxonomy\Events\ParentChanged;
use SohrabAzinfar\Taxonomy\Events\TermAttached;
use SohrabAzinfar\Taxonomy\Events\TermCreated;
use SohrabAzinfar\Taxonomy\Events\TermDeleted;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\Tests\Support\Models\Post;

it('defers post-operation events until an enclosing transaction commits', function () {
    $created = recordTaxonomyEvents([TermCreated::class]);

    $term = null;

    DB::transaction(function () use (&$term, $created): void {
        $term = termService()->create(termPayload());

        expect($created)->toHaveCount(0);
    });

    expect($term)->not->toBeNull()
        ->and($created)->toHaveCount(1);

    /** @var TermCreated $event */
    $event = $created[0];

    expect($event->term->getKey())->toBe($term->getKey());
});

it('defers nested assignment events until an enclosing transaction commits', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $term = termService()->create(termPayload());

    $attached = recordTaxonomyEvents([TermAttached::class]);

    DB::transaction(function () use ($post, $term, $attached): void {
        expect($post->attachTerm($term))->toBeTrue()
            ->and($attached)->toHaveCount(0);
    });

    expect($attached)->toHaveCount(1);
});

it('suppresses post-operation events when an enclosing transaction rolls back', function () {
    $created = recordTaxonomyEvents([TermCreated::class]);

    try {
        DB::transaction(function (): void {
            termService()->create(termPayload());

            throw new RuntimeException('rollback');
        });
    } catch (RuntimeException) {
        // Expected.
    }

    expect($created)->toHaveCount(0)
        ->and(Term::withTrashed()->count())->toBe(0);
});

it('suppresses parent changed events when the move transaction rolls back', function () {
    $firstParent = termService()->create(termPayload(['name' => 'First parent', 'slug' => 'first-parent']));
    $secondParent = termService()->create(termPayload(['name' => 'Second parent', 'slug' => 'second-parent']));
    $child = termService()->create(termPayload([
        'name' => 'Child',
        'slug' => 'child',
        'parent_id' => $firstParent->getKey(),
    ]));

    $changed = recordTaxonomyEvents([ParentChanged::class]);
    $shouldFail = true;

    Event::listen('eloquent.saving: '.Term::class, static function (Term $term) use (&$shouldFail): void {
        if ($shouldFail && $term->slug === 'child') {
            $shouldFail = false;

            throw new RuntimeException('forced failure');
        }
    });

    expect(fn () => hierarchyService()->move($child, $secondParent))
        ->toThrow(RuntimeException::class, 'forced failure');

    expect($changed)->toHaveCount(0)
        ->and(Term::query()->find($child->getKey())?->parent_id)->toBe($firstParent->getKey());
});

it('suppresses deletion events when the deletion transaction rolls back', function () {
    $term = termService()->create(termPayload());

    $deleted = recordTaxonomyEvents([TermDeleted::class]);
    $shouldFail = true;

    Event::listen('eloquent.deleting: '.Term::class, static function () use (&$shouldFail): void {
        if ($shouldFail) {
            $shouldFail = false;

            throw new RuntimeException('forced failure');
        }
    });

    expect(fn () => deletionService()->forceDelete($term))
        ->toThrow(RuntimeException::class, 'forced failure');

    expect($deleted)->toHaveCount(0)
        ->and(Term::withTrashed()->count())->toBe(1);
});

it('propagates listener exceptions after an enclosing transaction commits', function () {
    Event::listen(TermCreated::class, static function (): void {
        throw new RuntimeException('after commit failure');
    });

    expect(function (): void {
        DB::transaction(function (): void {
            termService()->create(termPayload());
        });
    })->toThrow(RuntimeException::class, 'after commit failure');

    expect(Term::withTrashed()->count())->toBe(1);
});
