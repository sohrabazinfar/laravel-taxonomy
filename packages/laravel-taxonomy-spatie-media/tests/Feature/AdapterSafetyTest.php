<?php

declare(strict_types=1);

use LogicException;
use SohrabAzinfar\Taxonomy\Exceptions\TermNotFoundException;
use SohrabAzinfar\TaxonomyMedia\Models\TermMediaOwner;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

it('prevents the media adapter from mutating or deleting a term', function () {
    $term = termService()->create(termPayload());
    $owner = TermMediaOwner::forTerm($term);

    expect(fn () => $owner->update(['name' => 'Changed']))
        ->toThrow(LogicException::class)
        ->and(fn () => $owner->delete())
        ->toThrow(LogicException::class);

    expect(termService()->findOrFail($term->getKey())->name)->toBe('News');
});

it('refuses instance deletes before spatie can delete media', function () {
    $term = termService()->create(termPayload());

    mediaService()->addImage($term, makeImageFile());

    $owner = TermMediaOwner::forTerm($term);

    expect(fn () => $owner->delete())->toThrow(LogicException::class)
        ->and(fn () => $owner->forceDelete())->toThrow(LogicException::class);

    expect(Media::query()->count())->toBe(1)
        ->and(mediaStoredFiles())->not->toBeEmpty()
        ->and(termService()->findOrFail($term->getKey())->name)->toBe('News');
});

it('refuses query-builder mutations on the adapter', function () {
    $term = termService()->create(termPayload());
    $key = $term->getKey();

    expect(fn () => TermMediaOwner::query()->whereKey($key)->delete())
        ->toThrow(LogicException::class)
        ->and(fn () => TermMediaOwner::query()->whereKey($key)->update(['name' => 'Changed']))
        ->toThrow(LogicException::class)
        ->and(fn () => TermMediaOwner::query()->insert(['name' => 'Injected']))
        ->toThrow(LogicException::class)
        ->and(fn () => TermMediaOwner::insert(['name' => 'Injected']))
        ->toThrow(LogicException::class);

    expect(termService()->findOrFail($key)->name)->toBe('News');
});

it('throws TermNotFoundException when the term behind the adapter is gone', function () {
    $term = termService()->create(termPayload());

    deletionService()->forceDelete($term);

    expect(fn () => TermMediaOwner::forTerm($term))
        ->toThrow(TermNotFoundException::class)
        ->and(fn () => mediaService()->images($term))
        ->toThrow(TermNotFoundException::class);
});

it('refuses even a clean save on the adapter', function () {
    $term = termService()->create(termPayload());
    $owner = TermMediaOwner::forTerm($term);

    expect(fn () => $owner->save())->toThrow(LogicException::class);
});
