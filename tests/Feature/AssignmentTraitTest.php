<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Relations\Relation;
use SohrabAzinfar\Taxonomy\Exceptions\AssignmentNotAllowedException;
use SohrabAzinfar\Taxonomy\Exceptions\TaxonomyNotFoundException;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\Tests\Support\Models\PlainModel;
use SohrabAzinfar\Taxonomy\Tests\Support\Models\Post;
use SohrabAzinfar\Taxonomy\Tests\Support\Models\Video;

function makePost(string $title = 'Post'): Post
{
    return Post::query()->create(['title' => $title]);
}

function makeVideo(string $title = 'Video'): Video
{
    return Video::query()->create(['title' => $title]);
}

it('attaches and queries a term through the trait', function () {
    $post = makePost();
    $term = termService()->create(termPayload());

    expect($post->attachTerm($term))->toBeTrue()
        ->and($post->hasTerm($term))->toBeTrue()
        ->and($post->terms()->count())->toBe(1)
        ->and($post->terms()->first()?->is($term))->toBeTrue()
        ->and($post->termsOf('category')->count())->toBe(1);
});

it('treats a duplicate attach as an idempotent false', function () {
    $post = makePost();
    $term = termService()->create(termPayload());

    expect($post->attachTerm($term))->toBeTrue()
        ->and($post->attachTerm($term))->toBeFalse()
        ->and($post->terms()->count())->toBe(1);
});

it('detaches a term through the trait', function () {
    $post = makePost();
    $term = termService()->create(termPayload());

    $post->attachTerm($term);

    expect($post->detachTerm($term))->toBeTrue()
        ->and($post->detachTerm($term))->toBeFalse()
        ->and($post->hasTerm($term))->toBeFalse()
        ->and($post->terms()->count())->toBe(0);
});

it('shares one term across polymorphic model classes', function () {
    $post = makePost();
    $video = makeVideo();
    $term = termService()->create(termPayload());

    expect($post->attachTerm($term))->toBeTrue()
        ->and($video->attachTerm($term))->toBeTrue();

    $assigned = $term->assignedModels();

    expect($assigned)->toHaveCount(2)
        ->and($assigned->contains(fn ($model): bool => $model->is($post)))->toBeTrue()
        ->and($assigned->contains(fn ($model): bool => $model->is($video)))->toBeTrue()
        ->and($term->assignedModelsOf(Post::class)->map(fn ($model) => $model->getKey())->all())->toBe([$post->getKey()])
        ->and($term->assignedModelsOf(Video::class)->map(fn ($model) => $model->getKey())->all())->toBe([$video->getKey()]);
});

it('resolves morph aliases when reading assigned models', function () {
    Relation::morphMap(['test-post' => Post::class], false);

    try {
        $post = makePost();
        $term = termService()->create(termPayload());

        $post->attachTerm($term);

        expect($term->assignedModelsOf('test-post')->map(fn ($model) => $model->getKey())->all())->toBe([$post->getKey()])
            ->and($term->assignedModelsOf(Post::class)->map(fn ($model) => $model->getKey())->all())->toBe([$post->getKey()]);
    } finally {
        Relation::morphMap([], false);
    }
});

it('returns an empty collection for a model class without assignments', function () {
    $term = termService()->create(termPayload());

    expect($term->assignedModelsOf(Post::class))->toBeEmpty();
});

it('rejects terms from an unknown taxonomy when filtering', function () {
    $post = makePost();

    $post->termsOf('missing');
})->throws(TaxonomyNotFoundException::class, 'missing');

it('rejects a soft deleted term', function () {
    $post = makePost();
    $term = termService()->create(termPayload());

    $term->delete();

    $post->attachTerm($term);
})->throws(AssignmentNotAllowedException::class, 'soft deleted');

it('rejects models that do not implement the contract', function () {
    $term = termService()->create(termPayload());
    $plain = PlainModel::query()->create(['title' => 'Plain']);

    assignmentService()->attach($plain, $term);
})->throws(AssignmentNotAllowedException::class, 'does not implement');

it('rejects model classes outside the taxonomy allowlist', function () {
    config()->set('taxonomy.taxonomies.category.models', [Video::class]);

    $post = makePost();
    $term = termService()->create(termPayload());

    $post->attachTerm($term);
})->throws(AssignmentNotAllowedException::class, 'not allowed');

it('allows model classes inside the taxonomy allowlist', function () {
    config()->set('taxonomy.taxonomies.category.models', [Post::class]);

    $post = makePost();
    $term = termService()->create(termPayload());

    expect($post->attachTerm($term))->toBeTrue();
});

it('excludes soft deleted terms from relation reads', function () {
    $post = makePost();
    $term = termService()->create(termPayload());

    $post->attachTerm($term);
    $term->delete();

    expect($post->terms()->count())->toBe(0)
        ->and($post->hasTerm($term))->toBeFalse()
        ->and(Term::withTrashed()->find($term->getKey())?->trashed())->toBeTrue();
});
