<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\Tests\Support\Models\Post;

it('soft deletes through the facade and removes assignments', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $term = termService()->create(termPayload());

    $post->attachTerm($term);
    Taxonomy::delete($term);

    expect(Term::query()->find($term->getKey()))->toBeNull()
        ->and(Term::withTrashed()->find($term->getKey())?->trashed())->toBeTrue()
        ->and(DB::table('termables')->count())->toBe(0)
        ->and(Post::query()->find($post->getKey()))->not->toBeNull();
});

it('exposes only trashed and with trashed queries through the facade', function () {
    $active = termService()->create(termPayload(['name' => 'Active', 'slug' => 'active']));
    $trashed = termService()->create(termPayload(['name' => 'Trashed', 'slug' => 'trashed']));

    Taxonomy::delete($trashed);

    expect(Taxonomy::terms('category')->pluck('id')->all())->toBe([$active->getKey()])
        ->and(Taxonomy::terms('category')->onlyTrashed()->pluck('id')->all())->toBe([$trashed->getKey()])
        ->and(Taxonomy::terms('category')->withTrashed()->count())->toBe(2);
});

it('restores only the targeted term', function () {
    $root = termService()->create(termPayload(['name' => 'Root', 'slug' => 'root']));
    $child = termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $root->getKey()]));

    config()->set('taxonomy.taxonomies.category.deletion.children', 'cascade');

    Taxonomy::delete($root);

    expect(Term::withTrashed()->find($child->getKey())?->trashed())->toBeTrue();

    Taxonomy::restore($root);

    expect(Term::query()->find($root->getKey()))->not->toBeNull()
        ->and(Term::query()->find($child->getKey()))->toBeNull();
});

it('does not recreate assignments when restoring a term', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $term = termService()->create(termPayload());

    $post->attachTerm($term);
    Taxonomy::delete($term);
    Taxonomy::restore($term);

    expect($post->hasTerm($term))->toBeFalse()
        ->and($post->terms()->count())->toBe(0);
});

it('force deletes through the facade', function () {
    $term = termService()->create(termPayload());

    Taxonomy::delete($term);
    Taxonomy::forceDelete($term);

    expect(Term::withTrashed()->find($term->getKey()))->toBeNull();
});
