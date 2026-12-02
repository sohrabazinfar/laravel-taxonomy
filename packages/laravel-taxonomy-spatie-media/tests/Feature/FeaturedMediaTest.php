<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Assert;
use SohrabAzinfar\Taxonomy\Exceptions\TermNotFoundException;
use SohrabAzinfar\TaxonomyMedia\Exceptions\InvalidFeaturedMediaException;
use SohrabAzinfar\TaxonomyMedia\Support\MediaCollections;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

it('selects an existing image as featured without adding media or files', function () {
    $term = termService()->create(termPayload());
    $media = mediaService();

    $image = $media->addImage($term, makeImageFile());

    $mediaCount = Media::query()->count();
    $fileCount = count(mediaStoredFiles());

    $featured = $media->setFeaturedImage($term, $image);

    expect($featured->getKey())->toBe($image->getKey())
        ->and($media->featuredImage($term)?->getKey())->toBe($image->getKey())
        ->and(Media::query()->count())->toBe($mediaCount)
        ->and(count(mediaStoredFiles()))->toBe($fileCount)
        ->and($featured->collection_name)->toBe(MediaCollections::IMAGES);
});

it('keeps at most one featured image per term', function () {
    $term = termService()->create(termPayload());
    $media = mediaService();

    $first = $media->addImage($term, makeImageFile('first.png'));
    $second = $media->addImage($term, makeImageFile('second.png'));

    $media->setFeaturedImage($term, $first);
    $media->setFeaturedImage($term, $second);

    $flagged = $media->images($term)
        ->filter(fn (Media $item): bool => (bool) $item->getCustomProperty(MediaCollections::FEATURED_PROPERTY, false))
        ->values();

    expect($flagged)->toHaveCount(1)
        ->and($flagged->first()?->getKey())->toBe($second->getKey())
        ->and($media->featuredImage($term)?->getKey())->toBe($second->getKey());
});

it('replaces the featured image and clears the previous marker', function () {
    $term = termService()->create(termPayload());
    $media = mediaService();

    $first = $media->addImage($term, makeImageFile('first.png'));
    $second = $media->addImage($term, makeImageFile('second.png'));

    $media->setFeaturedImage($term, $first);
    $media->setFeaturedImage($term, $second);

    expect((bool) $first->refresh()->getCustomProperty(MediaCollections::FEATURED_PROPERTY, false))->toBeFalse()
        ->and((bool) $second->refresh()->getCustomProperty(MediaCollections::FEATURED_PROPERTY, false))->toBeTrue();
});

it('clears the featured image', function () {
    $term = termService()->create(termPayload());
    $media = mediaService();

    $image = $media->addImage($term, makeImageFile());
    $media->setFeaturedImage($term, $image);

    $media->clearFeaturedImage($term);

    expect($media->featuredImage($term))->toBeNull()
        ->and((bool) $image->refresh()->getCustomProperty(MediaCollections::FEATURED_PROPERTY, false))->toBeFalse();
});

it('rejects featuring an attachment of the same term', function () {
    $term = termService()->create(termPayload());
    $media = mediaService();

    $attachment = $media->addAttachment($term, makeTextFile());

    expect(fn () => $media->setFeaturedImage($term, $attachment))
        ->toThrow(InvalidFeaturedMediaException::class);

    expect($media->featuredImage($term))->toBeNull();
});

it('rejects featuring an image that belongs to another term', function () {
    $term = termService()->create(termPayload());
    $other = termService()->create(termPayload(['name' => 'Other', 'slug' => 'other']));

    $foreign = mediaService()->addImage($other, makeImageFile());

    expect(fn () => mediaService()->setFeaturedImage($term, $foreign))
        ->toThrow(InvalidFeaturedMediaException::class);

    expect(mediaService()->featuredImage($term))->toBeNull()
        ->and(mediaService()->featuredImage($other))->toBeNull();
});

it('rejects featuring a media identifier that does not exist', function () {
    $term = termService()->create(termPayload());

    expect(fn () => mediaService()->setFeaturedImage($term, 999999))
        ->toThrow(InvalidFeaturedMediaException::class);
});

it('locks the term row while setting a featured image', function () {
    if (DB::connection()->getDriverName() === 'sqlite') {
        Assert::markTestSkipped('The SQLite grammar does not emit FOR UPDATE clauses.');
    }

    $term = termService()->create(termPayload());
    $image = mediaService()->addImage($term, makeImageFile());

    DB::flushQueryLog();
    DB::enableQueryLog();

    mediaService()->setFeaturedImage($term, $image);

    $queries = array_map(
        static fn (array $entry): string => strtolower((string) $entry['query']),
        DB::getQueryLog(),
    );

    DB::disableQueryLog();

    expect(collect($queries)->contains(
        static fn (string $query): bool => str_contains($query, 'for update'),
    ))->toBeTrue();
});

it('rejects featuring an image on a soft-deleted term', function () {
    $term = termService()->create(termPayload());
    $image = mediaService()->addImage($term, makeImageFile());

    deletionService()->delete($term);

    expect(fn () => mediaService()->setFeaturedImage($term, $image))
        ->toThrow(TermNotFoundException::class);
});

it('rolls back a failed featured change and keeps the previous featured image', function () {
    $term = termService()->create(termPayload());
    $media = mediaService();

    $first = $media->addImage($term, makeImageFile('first.png'));
    $second = $media->addImage($term, makeImageFile('second.png'));

    $media->setFeaturedImage($term, $first);

    $dispatcher = Media::getEventDispatcher();

    if ($dispatcher === null) {
        throw new RuntimeException('Media model has no event dispatcher.');
    }

    $key = 'eloquent.updating: '.Media::class;
    $original = $dispatcher->getListeners($key);
    $updates = 0;

    $dispatcher->listen($key, static function () use (&$updates): void {
        $updates++;

        if ($updates >= 2) {
            throw new RuntimeException('simulated media update failure');
        }
    });

    try {
        expect(fn () => $media->setFeaturedImage($term, $second))
            ->toThrow(RuntimeException::class);
    } finally {
        $dispatcher->forget($key);

        foreach ($original as $listener) {
            $dispatcher->listen($key, $listener);
        }
    }

    expect($updates)->toBeGreaterThanOrEqual(2)
        ->and((bool) Media::query()->find($first->getKey())?->getCustomProperty(MediaCollections::FEATURED_PROPERTY, false))->toBeTrue()
        ->and((bool) Media::query()->find($second->getKey())?->getCustomProperty(MediaCollections::FEATURED_PROPERTY, false))->toBeFalse()
        ->and($media->featuredImage($term)?->getKey())->toBe($first->getKey());
});
