<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Assert;
use SohrabAzinfar\Taxonomy\Exceptions\TermNotFoundException;
use SohrabAzinfar\TaxonomyMedia\Exceptions\MediaOperationFailedException;
use SohrabAzinfar\TaxonomyMedia\Models\TermMediaOwner;
use SohrabAzinfar\TaxonomyMedia\Support\MediaCollections;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

it('adds multiple images and attachments to a term', function () {
    $term = termService()->create(termPayload());
    $media = mediaService();

    $first = $media->addImage($term, makeImageFile('first.png'));
    $second = $media->addImage($term, makeImageFile('second.png'));
    $attachment = $media->addAttachment($term, makeTextFile());

    expect($first->collection_name)->toBe(MediaCollections::IMAGES)
        ->and($second->collection_name)->toBe(MediaCollections::IMAGES)
        ->and($attachment->collection_name)->toBe(MediaCollections::ATTACHMENTS)
        ->and($media->images($term))->toHaveCount(2)
        ->and($media->attachments($term))->toHaveCount(1);
});

it('preserves the caller source file when adding media', function () {
    $term = termService()->create(termPayload());
    $path = makeImageFile('source.png');

    mediaService()->addImage($term, $path);

    expect(is_file($path))->toBeTrue();
});

it('rejects an image when the file is not an allowed image mime type', function () {
    $term = termService()->create(termPayload());

    expect(fn () => mediaService()->addImage($term, makeTextFile('not-an-image.txt')))
        ->toThrow(MediaOperationFailedException::class);

    expect(mediaService()->images($term))->toHaveCount(0)
        ->and(Media::query()->count())->toBe(0);
});

it('rejects an attachment outside the configured mime allowlist', function () {
    $term = termService()->create(termPayload());

    expect(fn () => mediaService()->addAttachment($term, makeBinaryFile()))
        ->toThrow(MediaOperationFailedException::class);

    expect(mediaService()->attachments($term))->toHaveCount(0)
        ->and(Media::query()->count())->toBe(0);
});

it('honours a customized attachment mime allowlist', function () {
    config()->set('taxonomy-media.collections.attachments.mime_types', ['application/octet-stream']);

    $term = termService()->create(termPayload());

    $attachment = mediaService()->addAttachment($term, makeBinaryFile());

    expect($attachment->collection_name)->toBe(MediaCollections::ATTACHMENTS);
});

it('throws for a missing source file without creating media', function () {
    $term = termService()->create(termPayload());

    expect(fn () => mediaService()->addImage($term, mediaSourcePath('does-not-exist.png')))
        ->toThrow(MediaOperationFailedException::class);

    expect(Media::query()->count())->toBe(0);
});

it('deletes a media item and its stored file', function () {
    $term = termService()->create(termPayload());

    $image = mediaService()->addImage($term, makeImageFile());

    expect(mediaStoredFiles())->not->toBeEmpty();

    mediaService()->deleteMedia($term, $image);

    expect(mediaService()->images($term))->toHaveCount(0)
        ->and(mediaStoredFiles())->toBeEmpty();
});

it('rejects deleting media that belongs to another term', function () {
    $term = termService()->create(termPayload());
    $other = termService()->create(termPayload(['name' => 'Other', 'slug' => 'other']));

    $image = mediaService()->addImage($other, makeImageFile());

    expect(fn () => mediaService()->deleteMedia($term, $image))
        ->toThrow(MediaOperationFailedException::class);
});

it('compensates a failed add when the media row is created but an event fails', function () {
    $term = termService()->create(termPayload());

    expect(fn () => withFailingMediaEvent(
        'created',
        fn () => mediaService()->addImage($term, makeImageFile()),
    ))->toThrow(MediaOperationFailedException::class);

    expect(Media::query()->count())->toBe(0)
        ->and(mediaStoredFiles())->toBeEmpty();
});

it('does not delete media added concurrently when an add fails', function () {
    if (DB::connection()->getDriverName() === 'sqlite') {
        Assert::markTestSkipped('SQLite uses one shared in-memory connection; run against a server engine.');
    }

    $term = termService()->create(termPayload());

    config()->set('database.connections.concurrent', config('database.connections.'.config('database.default')));
    DB::purge('concurrent');

    $dispatcher = Media::getEventDispatcher();

    if ($dispatcher === null) {
        throw new RuntimeException('Media model has no event dispatcher.');
    }

    $key = 'eloquent.creating: '.Media::class;
    $original = $dispatcher->getListeners($key);
    $inserted = false;

    $dispatcher->listen($key, function () use (&$inserted, $term): void {
        if ($inserted) {
            return;
        }

        $inserted = true;

        DB::connection('concurrent')->table('media')->insert([
            'model_type' => (new TermMediaOwner)->getMorphClass(),
            'model_id' => $term->getKey(),
            'uuid' => (string) Str::uuid(),
            'collection_name' => MediaCollections::IMAGES,
            'name' => 'concurrent',
            'file_name' => 'concurrent.png',
            'mime_type' => 'image/png',
            'disk' => 'media-test',
            'conversions_disk' => 'media-test',
            'size' => 1,
            'manipulations' => '[]',
            'custom_properties' => '[]',
            'generated_conversions' => '[]',
            'responsive_images' => '[]',
            'order_column' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    });

    try {
        expect(fn () => withFailingMediaEvent(
            'created',
            fn () => mediaService()->addImage($term, makeImageFile()),
        ))->toThrow(MediaOperationFailedException::class);
    } finally {
        $dispatcher->forget($key);

        foreach ($original as $listener) {
            $dispatcher->listen($key, $listener);
        }
    }

    expect($inserted)->toBeTrue()
        ->and(Media::query()->count())->toBe(1)
        ->and(Media::query()->where('name', 'concurrent')->exists())->toBeTrue();
});

it('keeps the original add failure when compensation cleanup also fails', function () {
    $term = termService()->create(termPayload());

    $dispatcher = Media::getEventDispatcher();

    if ($dispatcher === null) {
        throw new RuntimeException('Media model has no event dispatcher.');
    }

    $createdKey = 'eloquent.created: '.Media::class;
    $deletingKey = 'eloquent.deleting: '.Media::class;
    $originalCreated = $dispatcher->getListeners($createdKey);
    $originalDeleting = $dispatcher->getListeners($deletingKey);

    $dispatcher->listen($createdKey, static function (): void {
        throw new RuntimeException('primary add failure');
    });

    $dispatcher->listen($deletingKey, static function (): void {
        throw new RuntimeException('cleanup failure');
    });

    try {
        $caught = null;

        try {
            mediaService()->addImage($term, makeImageFile());
        } catch (Throwable $exception) {
            $caught = $exception;
        }

        expect($caught)->toBeInstanceOf(MediaOperationFailedException::class)
            ->and($caught?->getPrevious()?->getMessage())->toBe('primary add failure');
    } finally {
        $dispatcher->forget($createdKey);
        $dispatcher->forget($deletingKey);

        foreach ($originalCreated as $listener) {
            $dispatcher->listen($createdKey, $listener);
        }

        foreach ($originalDeleting as $listener) {
            $dispatcher->listen($deletingKey, $listener);
        }
    }

    expect(Media::query()->count())->toBe(0);
});

it('locks the term row while adding media', function () {
    if (DB::connection()->getDriverName() === 'sqlite') {
        Assert::markTestSkipped('The SQLite grammar does not emit FOR UPDATE clauses.');
    }

    $term = termService()->create(termPayload());

    DB::flushQueryLog();
    DB::enableQueryLog();

    mediaService()->addImage($term, makeImageFile());

    $queries = array_map(
        static fn (array $entry): string => strtolower((string) $entry['query']),
        DB::getQueryLog(),
    );

    DB::disableQueryLog();

    expect(collect($queries)->contains(
        static fn (string $query): bool => str_contains($query, 'for update'),
    ))->toBeTrue();
});

it('rejects adding media to a soft-deleted term', function () {
    $term = termService()->create(termPayload());

    deletionService()->delete($term);

    expect(fn () => mediaService()->addImage($term, makeImageFile()))
        ->toThrow(TermNotFoundException::class);

    expect(Media::query()->count())->toBe(0);
});
