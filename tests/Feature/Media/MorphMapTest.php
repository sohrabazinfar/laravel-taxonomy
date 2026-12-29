<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\TaxonomyServiceProvider;
use SohrabAzinfar\Taxonomy\Tests\Support\Models\Post;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

it('stores the Term class as the morph type by default', function () {
    $term = termService()->create(termPayload());

    $image = mediaService()->addImage($term, makeImageFile());

    expect($image->model_type)->toBe(Term::class)
        ->and(mediaService()->images($term))->toHaveCount(1)
        ->and(mediaService()->featuredImage($term))->toBeNull();
});

it('stores a configured morph alias and resolves it', function () {
    config()->set('taxonomy-media.morph_alias', 'term-media');
    Relation::morphMap(['term-media' => Term::class]);

    $term = termService()->create(termPayload());

    $image = mediaService()->addImage($term, makeImageFile());

    expect($image->model_type)->toBe('term-media')
        ->and(mediaService()->images($term))->toHaveCount(1)
        ->and(mediaService()->featuredImage($term))->toBeNull();
});

it('stores the Term FQCN when a morph map exists without Term', function () {
    Relation::morphMap(['post' => Post::class]);

    $term = termService()->create(termPayload());

    $image = mediaService()->addImage($term, makeImageFile());

    expect($image->model_type)->toBe(Term::class)
        ->and(mediaService()->images($term))->toHaveCount(1);
});

it('uses a configured alias when enforceMorphMap includes it', function () {
    config()->set('taxonomy-media.morph_alias', 'term-media');
    Relation::enforceMorphMap(['term-media' => Term::class]);

    $term = termService()->create(termPayload());

    $image = mediaService()->addImage($term, makeImageFile());

    expect($image->model_type)->toBe('term-media')
        ->and(mediaService()->images($term))->toHaveCount(1);
});

it('registers a configured morph alias during provider boot', function () {
    config()->set('taxonomy-media.morph_alias', 'term-media');

    (new TaxonomyServiceProvider(app()))->boot();

    expect(Relation::getMorphedModel('term-media'))->toBe(Term::class);
});

it('does not overwrite an application morph alias', function () {
    config()->set('taxonomy-media.morph_alias', 'term');
    Relation::morphMap(['term' => Post::class]);

    (new TaxonomyServiceProvider(app()))->boot();

    expect(Relation::getMorphedModel('term'))->toBe(Post::class);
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
