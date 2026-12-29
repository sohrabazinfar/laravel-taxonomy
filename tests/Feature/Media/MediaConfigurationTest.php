<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Exceptions\MediaOperationFailedException;
use SohrabAzinfar\Taxonomy\Services\TermMediaService;
use SohrabAzinfar\Taxonomy\Support\MediaCollections;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

it('registers configurable media collections with disks and conversions', function () {
    config()->set('filesystems.disks.media-alt', [
        'driver' => 'local',
        'root' => storage_path('app/media-alt'),
        'throw' => true,
    ]);

    config()->set('taxonomy-media.collections.media', [
        'disk' => 'media-alt',
        'conversions_disk' => 'media-alt',
        'mime_types' => ['image/png'],
        'conversions' => [
            'thumb' => [
                'width' => 1,
                'height' => 1,
                'format' => 'jpg',
                'quality' => 80,
                'non_queued' => true,
            ],
        ],
    ]);

    expect(MediaCollections::isConfigured('media'))->toBeTrue()
        ->and(MediaCollections::all())->toContain('images', 'attachments', 'media');

    $term = termService()->create(termPayload());

    $collection = $term->getMediaCollection('media');

    expect($collection)->not->toBeNull()
        ->and($collection?->diskName)->toBe('media-alt')
        ->and($collection?->acceptsMimeTypes)->toBe(['image/png']);

    $media = mediaService()->addMedia($term, makeImageFile(), 'media');

    $media->refresh();

    expect($media->collection_name)->toBe('media')
        ->and($media->disk)->toBe('media-alt')
        ->and($media->conversions_disk)->toBe('media-alt')
        ->and($term->refresh()->getMedia('media'))->toHaveCount(1)
        ->and(mediaService()->media($term, 'media'))->toHaveCount(1)
        ->and($media->hasGeneratedConversion('thumb'))->toBeTrue()
        ->and(is_file($media->getPath('thumb')))->toBeTrue();
});

it('applies configured conversions only to their collection', function () {
    config()->set('taxonomy-media.collections.images.conversions', [
        'preview' => [
            'width' => 1,
            'height' => 1,
            'format' => 'jpg',
            'non_queued' => true,
        ],
    ]);

    $term = termService()->create(termPayload());

    $image = mediaService()->addImage($term, makeImageFile());

    expect($image->refresh()->hasGeneratedConversion('preview'))->toBeTrue()
        ->and($image->getMediaConversionNames())->toContain('preview');
});

it('enforces the configured mime types on custom collections', function () {
    config()->set('taxonomy-media.collections.images', [
        'disk' => null,
        'mime_types' => ['image/png'],
        'conversions' => [],
    ]);

    $term = termService()->create(termPayload());

    expect(fn () => mediaService()->addImage($term, makeTextFile('not-an-image.txt')))
        ->toThrow(MediaOperationFailedException::class);
});

it('rejects adding media to an unconfigured collection', function () {
    $term = termService()->create(termPayload());

    expect(fn () => app(TermMediaService::class)->addMedia($term, makeImageFile(), 'unknown'))
        ->toThrow(InvalidArgumentException::class);

    expect(Media::query()->count())->toBe(0);
});
