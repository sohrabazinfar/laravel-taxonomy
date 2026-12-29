<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use SohrabAzinfar\Taxonomy\Events\TermDeleting;
use SohrabAzinfar\Taxonomy\Exceptions\InvalidParentException;
use SohrabAzinfar\Taxonomy\Exceptions\MediaOperationFailedException;
use SohrabAzinfar\Taxonomy\Models\Term;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

it('retains media when a term is soft deleted and after it is restored', function () {
    $term = termService()->create(termPayload());

    mediaService()->addImage($term, makeImageFile());

    deletionService()->delete($term);

    expect(Media::query()->count())->toBe(1)
        ->and(mediaStoredFiles())->not->toBeEmpty();

    deletionService()->restore($term);

    expect(mediaService()->images($term->refresh()))->toHaveCount(1);
});

it('deletes media and files when a term is force deleted', function () {
    $term = termService()->create(termPayload());

    mediaService()->addImage($term, makeImageFile());
    mediaService()->addAttachment($term, makeTextFile());

    expect(Media::query()->count())->toBe(2);

    deletionService()->forceDelete($term);

    expect(Media::query()->count())->toBe(0)
        ->and(mediaStoredFiles())->toBeEmpty();
});

it('deletes media of every descendant on a force cascade delete', function () {
    hierarchicalCategory('cascade');

    $parent = termService()->create(termPayload(['name' => 'Parent', 'slug' => 'parent']));
    $child = termService()->create(termPayload([
        'name' => 'Child',
        'slug' => 'child',
        'parent_id' => $parent->getKey(),
    ]));
    $grandchild = termService()->create(termPayload([
        'name' => 'Grandchild',
        'slug' => 'grandchild',
        'parent_id' => $child->getKey(),
    ]));

    mediaService()->addImage($parent, makeImageFile('parent.png'));
    mediaService()->addImage($child, makeImageFile('child.png'));
    mediaService()->addImage($grandchild, makeImageFile('grandchild.png'));

    expect(Media::query()->count())->toBe(3);

    deletionService()->forceDelete($parent);

    expect(Media::query()->count())->toBe(0)
        ->and(mediaStoredFiles())->toBeEmpty();
});

it('retains descendant media on a soft cascade delete', function () {
    hierarchicalCategory('cascade');

    $parent = termService()->create(termPayload(['name' => 'Parent', 'slug' => 'parent']));
    $child = termService()->create(termPayload([
        'name' => 'Child',
        'slug' => 'child',
        'parent_id' => $parent->getKey(),
    ]));

    mediaService()->addImage($parent, makeImageFile('parent.png'));
    mediaService()->addImage($child, makeImageFile('child.png'));

    deletionService()->delete($parent);

    expect(Media::query()->count())->toBe(2);
});

it('compensates a failed add without leaving a media row or file', function () {
    $term = termService()->create(termPayload());
    $blocked = storage_path('app/media-test-blocked');

    file_put_contents($blocked, 'not a directory');

    config()->set('filesystems.disks.media-test.root', $blocked);

    try {
        expect(fn () => mediaService()->addImage($term, makeImageFile()))
            ->toThrow(MediaOperationFailedException::class);
    } finally {
        @unlink($blocked);
    }

    expect(Media::query()->count())->toBe(0)
        ->and(mediaStoredFiles())->toBeEmpty();
});

it('deletes media natively when a term is force deleted directly through eloquent', function () {
    $term = termService()->create(termPayload());

    mediaService()->addImage($term, makeImageFile());

    $term->forceDelete();

    expect(Media::query()->count())->toBe(0)
        ->and(mediaStoredFiles())->toBeEmpty();
});

it('retains descendant media when a force delete promotes the children', function () {
    hierarchicalCategory('promote');

    $parent = termService()->create(termPayload(['name' => 'Parent', 'slug' => 'parent']));
    $child = termService()->create(termPayload([
        'name' => 'Child',
        'slug' => 'child',
        'parent_id' => $parent->getKey(),
    ]));

    $parentImage = mediaService()->addImage($parent, makeImageFile('parent.png'));
    $childImage = mediaService()->addImage($child, makeImageFile('child.png'));

    deletionService()->forceDelete($parent);

    expect(Media::query()->count())->toBe(1)
        ->and(Media::query()->whereKey($childImage->getKey())->exists())->toBeTrue()
        ->and(Media::query()->whereKey($parentImage->getKey())->exists())->toBeFalse()
        ->and(termService()->findOrFail($child->getKey())->parent_id)->toBeNull();
});

it('retains media when a force delete is rejected by the restrict policy', function () {
    hierarchicalCategory('restrict');

    $parent = termService()->create(termPayload(['name' => 'Parent', 'slug' => 'parent']));
    $child = termService()->create(termPayload([
        'name' => 'Child',
        'slug' => 'child',
        'parent_id' => $parent->getKey(),
    ]));

    mediaService()->addImage($parent, makeImageFile('parent.png'));
    mediaService()->addImage($child, makeImageFile('child.png'));

    expect(fn () => deletionService()->forceDelete($parent))
        ->toThrow(InvalidParentException::class);

    expect(Media::query()->count())->toBe(2)
        ->and(mediaStoredFiles())->not->toBeEmpty();
});

it('retains media of a child moved out during a force cascade delete', function () {
    hierarchicalCategory('cascade');

    $parent = termService()->create(termPayload(['name' => 'Parent', 'slug' => 'parent']));
    $child = termService()->create(termPayload([
        'name' => 'Child',
        'slug' => 'child',
        'parent_id' => $parent->getKey(),
    ]));

    $childImage = mediaService()->addImage($child, makeImageFile('child.png'));

    Event::listen(TermDeleting::class, function () use ($child): void {
        $child->parent_id = null;
        $child->save();
    });

    deletionService()->forceDelete($parent);

    expect(Media::query()->whereKey($childImage->getKey())->exists())->toBeTrue()
        ->and(termService()->findOrFail($child->getKey())->parent_id)->toBeNull();
});

it('cleans media of a child created during a force cascade delete', function () {
    hierarchicalCategory('cascade');

    $parent = termService()->create(termPayload(['name' => 'Parent', 'slug' => 'parent']));

    mediaService()->addImage($parent, makeImageFile('parent.png'));

    Event::listen(TermDeleting::class, function () use ($parent): void {
        $child = termService()->create(termPayload([
            'name' => 'Child',
            'slug' => 'child',
            'parent_id' => $parent->getKey(),
        ]));

        mediaService()->addImage($child, makeImageFile('child.png'));
    });

    deletionService()->forceDelete($parent);

    expect(Media::query()->count())->toBe(0)
        ->and(mediaStoredFiles())->toBeEmpty();
});

it('sweeps media left orphaned by a direct database delete on the next service delete', function () {
    $orphan = termService()->create(termPayload(['name' => 'Orphan', 'slug' => 'orphan']));

    mediaService()->addImage($orphan, makeImageFile('orphan.png'));

    DB::table('terms')->where('id', $orphan->getKey())->delete();

    expect(Media::query()->count())->toBe(1);

    $term = termService()->create(termPayload());

    deletionService()->forceDelete($term);

    expect(Media::query()->count())->toBe(0)
        ->and(mediaStoredFiles())->toBeEmpty();
});

it('does not purge media of a live term hidden by an application global scope', function () {
    $term = termService()->create(termPayload());

    mediaService()->addImage($term, makeImageFile());

    Term::addGlobalScope('hide-news', static fn ($query) => $query->where('name', '!=', 'News'));

    try {
        expect(mediaService()->purgeOrphanedMedia())->toBe(0)
            ->and(Media::query()->count())->toBe(1)
            ->and(mediaStoredFiles())->not->toBeEmpty();
    } finally {
        Term::clearBootedModels();
    }
});

it('does not purge media of a soft-deleted term', function () {
    $term = termService()->create(termPayload());

    mediaService()->addImage($term, makeImageFile());

    deletionService()->delete($term);

    expect(mediaService()->purgeOrphanedMedia())->toBe(0)
        ->and(Media::query()->count())->toBe(1);
});

it('does not purge media that belongs to another morph type', function () {
    DB::table('media')->insert([
        'model_type' => 'App\\OtherMediaOwner',
        'model_id' => 999,
        'collection_name' => 'images',
        'name' => 'other',
        'file_name' => 'other.jpg',
        'mime_type' => 'image/jpeg',
        'disk' => 'media-test',
        'size' => 1,
        'manipulations' => '[]',
        'custom_properties' => '[]',
        'generated_conversions' => '[]',
        'responsive_images' => '[]',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(mediaService()->purgeOrphanedMedia())->toBe(0)
        ->and(Media::query()->count())->toBe(1);
});

it('purges orphaned media idempotently', function () {
    $orphan = termService()->create(termPayload(['name' => 'Orphan', 'slug' => 'orphan']));

    mediaService()->addImage($orphan, makeImageFile('orphan.png'));

    DB::table('terms')->where('id', $orphan->getKey())->delete();

    expect(mediaService()->purgeOrphanedMedia())->toBe(1)
        ->and(mediaService()->purgeOrphanedMedia())->toBe(0)
        ->and(Media::query()->count())->toBe(0)
        ->and(mediaStoredFiles())->toBeEmpty();
});

it('purges media for explicit term ids without deleting other terms media', function () {
    $term = termService()->create(termPayload());
    $other = termService()->create(termPayload(['name' => 'Other', 'slug' => 'other']));

    mediaService()->addImage($term, makeImageFile('term.png'));
    mediaService()->addAttachment($term, makeTextFile());
    $otherImage = mediaService()->addImage($other, makeImageFile('other.png'));

    expect(mediaService()->purgeForTerms([$term->getKey()]))->toBe(2)
        ->and(Media::query()->whereKey($otherImage->getKey())->exists())->toBeTrue()
        ->and(termService()->findOrFail($term->getKey())->name)->toBe('News');
});
