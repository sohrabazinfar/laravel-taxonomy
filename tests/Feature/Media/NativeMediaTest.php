<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Models\Term;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

it('uses native spatie contracts and traits on the Term model', function () {
    $term = termService()->create(termPayload());

    expect($term)->toBeInstanceOf(HasMedia::class);

    $media = $term->addMedia(makeImageFile())
        ->usingName('Cover')
        ->toMediaCollection('images');

    expect($media->model_type)->toBe(Term::class)
        ->and((int) $media->model_id)->toBe($term->getKey())
        ->and($term->refresh()->getMedia('images'))->toHaveCount(1)
        ->and($term->getFirstMedia('images')?->getKey())->toBe($media->getKey());
});

it('deletes media natively through the Term media relation', function () {
    $term = termService()->create(termPayload());
    $media = $term->addMedia(makeImageFile())->toMediaCollection('images');

    $media->delete();

    expect($term->refresh()->getMedia('images'))->toHaveCount(0)
        ->and(Media::query()->count())->toBe(0);
});

it('deletes media natively when a Term is force deleted through eloquent', function () {
    $term = termService()->create(termPayload());

    mediaService()->addImage($term, makeImageFile());

    expect(Media::query()->count())->toBe(1)
        ->and(mediaStoredFiles())->not->toBeEmpty();

    $term->forceDelete();

    expect(Media::query()->count())->toBe(0)
        ->and(mediaStoredFiles())->toBeEmpty();
});
