<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\TaxonomyMedia\Models\TermMediaOwner;
use SohrabAzinfar\TaxonomyMedia\TaxonomyMediaServiceProvider;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

it('stores a configured morph alias and resolves it', function () {
    config()->set('taxonomy-media.morph_alias', 'term-media');
    Relation::morphMap(['term-media' => TermMediaOwner::class]);

    $term = termService()->create(termPayload());

    $image = mediaService()->addImage($term, makeImageFile());

    expect($image->model_type)->toBe('term-media')
        ->and(mediaService()->images($term))->toHaveCount(1)
        ->and(mediaService()->featuredImage($term))->toBeNull();
});

it('falls back to the adapter FQCN when enforceMorphMap omits it', function () {
    Relation::enforceMorphMap(['term' => Term::class]);

    $term = termService()->create(termPayload());

    $image = mediaService()->addImage($term, makeImageFile());

    expect($image->model_type)->toBe(TermMediaOwner::class)
        ->and(mediaService()->images($term))->toHaveCount(1);
});

it('uses a configured alias when enforceMorphMap includes it', function () {
    config()->set('taxonomy-media.morph_alias', 'term-media');
    Relation::enforceMorphMap(['term-media' => TermMediaOwner::class]);

    $term = termService()->create(termPayload());

    $image = mediaService()->addImage($term, makeImageFile());

    expect($image->model_type)->toBe('term-media')
        ->and(mediaService()->images($term))->toHaveCount(1);
});

it('does not overwrite an application morph alias', function () {
    config()->set('taxonomy-media.morph_alias', 'term');
    Relation::morphMap(['term' => Term::class]);

    (new TaxonomyMediaServiceProvider(app()))->boot();

    expect(Relation::getMorphedModel('term'))->toBe(Term::class);
});

it('purges media stored under a configured legacy morph alias', function () {
    $term = termService()->create(termPayload());

    mediaService()->addImage($term, makeImageFile());

    DB::table('media')->update(['model_type' => 'old-term-media']);

    config()->set('taxonomy-media.legacy_morph_aliases', ['old-term-media']);

    $term->forceDelete();

    expect(mediaService()->purgeOrphanedMedia())->toBe(1)
        ->and(Media::query()->count())->toBe(0);
});

it('reads and deletes media stored under a legacy morph alias', function () {
    $term = termService()->create(termPayload());

    $image = mediaService()->addImage($term, makeImageFile());

    DB::table('media')->update(['model_type' => 'old-term-media']);

    config()->set('taxonomy-media.legacy_morph_aliases', ['old-term-media']);

    expect(mediaService()->images($term->refresh()))->toHaveCount(1);

    mediaService()->deleteMedia($term, $image->getKey());

    expect(Media::query()->count())->toBe(0);
});
