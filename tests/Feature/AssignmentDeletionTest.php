<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\Tests\Support\Models\Post;

/**
 * @return array{Post, Term}
 */
function assignedPostWithTerm(): array
{
    $post = Post::query()->create(['title' => 'Post']);
    $term = termService()->create(termPayload());

    $post->attachTerm($term);

    return [$post, $term];
}

it('detaches assignments when a term is soft deleted through the deletion service', function () {
    [$post, $term] = assignedPostWithTerm();

    deletionService()->delete($term);

    expect(DB::table('termables')->count())->toBe(0)
        ->and(Post::query()->find($post->getKey()))->not->toBeNull()
        ->and(Term::withTrashed()->find($term->getKey())?->trashed())->toBeTrue();
});

it('detaches assignments when a term is force deleted through the deletion service', function () {
    [$post, $term] = assignedPostWithTerm();

    deletionService()->forceDelete($term);

    expect(DB::table('termables')->count())->toBe(0)
        ->and(Post::query()->find($post->getKey()))->not->toBeNull()
        ->and(Term::withTrashed()->find($term->getKey()))->toBeNull();
});

it('detaches assignments when a term is force deleted directly', function () {
    [$post, $term] = assignedPostWithTerm();

    $term->forceDelete();

    expect(DB::table('termables')->count())->toBe(0)
        ->and(Post::query()->find($post->getKey()))->not->toBeNull();
});

it('keeps the model when every assigned term is deleted', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    $post->syncTerms([$first, $second]);

    deletionService()->delete($first);
    deletionService()->delete($second);

    expect(Post::query()->find($post->getKey()))->not->toBeNull()
        ->and($post->terms()->count())->toBe(0);
});
