<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use SohrabAzinfar\Taxonomy\Exceptions\AssignmentNotAllowedException;
use SohrabAzinfar\Taxonomy\Exceptions\SingleAssignmentViolationException;
use SohrabAzinfar\Taxonomy\Exceptions\TaxonomyNotFoundException;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\Tests\Support\Models\Post;
use SohrabAzinfar\Taxonomy\Tests\Support\Models\ScopedPost;
use SohrabAzinfar\Taxonomy\Tests\Support\Models\Video;

function singleTerm(string $name, string $slug): Term
{
    return termService()->create(termPayload([
        'taxonomy' => 'single',
        'name' => $name,
        'slug' => $slug,
    ]));
}

function tagTerm(string $name, string $slug): Term
{
    return termService()->create(termPayload([
        'taxonomy' => 'tag',
        'name' => $name,
        'slug' => $slug,
    ]));
}

beforeEach(function () {
    config()->set('taxonomy.taxonomies.single', [
        'assignment' => 'single',
    ]);

    config()->set('taxonomy.taxonomies.tag', [
        'assignment' => 'multiple',
    ]);
});

it('allows multiple terms from a multiple taxonomy', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    expect($post->attachTerm($first))->toBeTrue()
        ->and($post->attachTerm($second))->toBeTrue()
        ->and($post->termsOf('category')->count())->toBe(2);
});

it('rejects a second term from a single taxonomy', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $first = singleTerm('First', 'first');
    $second = singleTerm('Second', 'second');

    expect($post->attachTerm($first))->toBeTrue();

    $exception = null;

    try {
        $post->attachTerm($second);
    } catch (SingleAssignmentViolationException $caught) {
        $exception = $caught;
    }

    expect($exception)->toBeInstanceOf(SingleAssignmentViolationException::class)
        ->and($exception?->getMessage())->toContain('single assignment')
        ->and($post->hasTerm($first))->toBeTrue()
        ->and($post->hasTerm($second))->toBeFalse()
        ->and($post->termsOf('single')->count())->toBe(1);
});

it('treats reattaching the same term as an idempotent false in single mode', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $term = singleTerm('First', 'first');

    expect($post->attachTerm($term))->toBeTrue()
        ->and($post->attachTerm($term))->toBeFalse()
        ->and($post->termsOf('single')->count())->toBe(1);
});

it('enforces pivot uniqueness at the database level', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $term = termService()->create(termPayload());

    $post->attachTerm($term);

    $exception = null;

    try {
        DB::transaction(function () use ($post, $term): void {
            DB::table('termables')->insert([
                'term_id' => $term->getKey(),
                'termable_type' => $post->getMorphClass(),
                'termable_id' => $post->getKey(),
            ]);
        });
    } catch (QueryException $caught) {
        $exception = $caught;
    }

    expect($exception)->toBeInstanceOf(QueryException::class)
        ->and(DB::table('termables')->count())->toBe(1);
});

it('rejects an unsaved model in single mode', function () {
    $term = singleTerm('First', 'first');
    $post = new Post(['title' => 'Unsaved']);

    $exception = null;

    try {
        $post->attachTerm($term);
    } catch (AssignmentNotAllowedException $caught) {
        $exception = $caught;
    }

    expect($exception)->toBeInstanceOf(AssignmentNotAllowedException::class)
        ->and($exception?->getMessage())->toContain('must be persisted')
        ->and(DB::table('termables')->count())->toBe(0);
});

it('rejects an unsaved model during a single-mode sync', function () {
    $term = singleTerm('First', 'first');
    $post = new Post(['title' => 'Unsaved']);

    $exception = null;

    try {
        $post->syncTerms([$term]);
    } catch (AssignmentNotAllowedException $caught) {
        $exception = $caught;
    }

    expect($exception)->toBeInstanceOf(AssignmentNotAllowedException::class)
        ->and($exception?->getMessage())->toContain('must be persisted')
        ->and(DB::table('termables')->count())->toBe(0);
});

it('rejects a model hidden by a global scope in single mode', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $hidden = ScopedPost::query()->withoutGlobalScopes()->findOrFail($post->getKey());
    $term = singleTerm('First', 'first');

    $exception = null;

    try {
        $hidden->attachTerm($term);
    } catch (AssignmentNotAllowedException $caught) {
        $exception = $caught;
    }

    expect($exception)->toBeInstanceOf(AssignmentNotAllowedException::class)
        ->and($exception?->getMessage())->toContain('could not be locked')
        ->and(DB::table('termables')->count())->toBe(0);
});

it('keeps successful single and multiple assignments after lock hardening', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $single = singleTerm('Only', 'only');
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    expect($post->attachTerm($single))->toBeTrue()
        ->and($post->attachTerm($first))->toBeTrue()
        ->and($post->attachTerm($second))->toBeTrue()
        ->and($post->terms()->count())->toBe(3);
});

it('enforces single mode per taxonomy regardless of language', function () {
    config()->set('taxonomy.languages', ['en', 'fa']);

    $post = Post::query()->create(['title' => 'Post']);
    $english = singleTerm('First', 'first');
    $persian = termService()->create(termPayload([
        'taxonomy' => 'single',
        'language' => 'fa',
        'name' => 'Second',
        'slug' => 'second',
    ]));

    $post->attachTerm($english);
    $post->attachTerm($persian);
})->throws(SingleAssignmentViolationException::class);

it('allows single and multiple taxonomies side by side', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $single = singleTerm('Only', 'only');
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    expect($post->attachTerm($single))->toBeTrue()
        ->and($post->attachTerm($first))->toBeTrue()
        ->and($post->attachTerm($second))->toBeTrue()
        ->and($post->terms()->count())->toBe(3);
});

it('rejects a sync target with two terms from a single taxonomy before writing', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $first = singleTerm('First', 'first');
    $second = singleTerm('Second', 'second');

    $post->attachTerm($first);

    $exception = null;

    try {
        $post->syncTerms([$first, $second]);
    } catch (SingleAssignmentViolationException $caught) {
        $exception = $caught;
    }

    expect($exception)->toBeInstanceOf(SingleAssignmentViolationException::class)
        ->and($exception?->getMessage())->toContain('single assignment')
        ->and($post->hasTerm($first))->toBeTrue()
        ->and($post->hasTerm($second))->toBeFalse();
});

it('replaces a single assignment through sync', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $first = singleTerm('First', 'first');
    $second = singleTerm('Second', 'second');

    $post->attachTerm($first);
    $post->syncTerms([$second]);

    expect($post->hasTerm($first))->toBeFalse()
        ->and($post->hasTerm($second))->toBeTrue()
        ->and($post->termsOf('single')->count())->toBe(1);
});

it('validates the whole sync target set before changing assignments', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $current = termService()->create(termPayload(['name' => 'Current', 'slug' => 'current']));
    $trashed = termService()->create(termPayload(['name' => 'Trashed', 'slug' => 'trashed']));
    $target = termService()->create(termPayload(['name' => 'Target', 'slug' => 'target']));

    $post->attachTerm($current);
    $trashed->delete();

    $exception = null;

    try {
        $post->syncTerms([$trashed, $target]);
    } catch (AssignmentNotAllowedException $caught) {
        $exception = $caught;
    }

    expect($exception)->toBeInstanceOf(AssignmentNotAllowedException::class)
        ->and($exception?->getMessage())->toContain('soft deleted')
        ->and($post->hasTerm($current))->toBeTrue()
        ->and($post->hasTerm($target))->toBeFalse();
});

it('treats an empty sync as a no-op', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $term = termService()->create(termPayload());

    $post->attachTerm($term);
    $post->syncTerms([]);

    expect($post->hasTerm($term))->toBeTrue()
        ->and($post->terms()->count())->toBe(1);
});

it('replaces only the taxonomies present in a sync', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $category = termService()->create(termPayload(['name' => 'Category', 'slug' => 'category']));
    $replacement = termService()->create(termPayload(['name' => 'Replacement', 'slug' => 'replacement']));
    $tag = tagTerm('Tag', 'tag');

    $post->syncTerms([$category, $tag]);
    $post->syncTerms([$replacement]);

    expect($post->hasTerm($category))->toBeFalse()
        ->and($post->hasTerm($replacement))->toBeTrue()
        ->and($post->hasTerm($tag))->toBeTrue()
        ->and($post->terms()->count())->toBe(2);
});

it('detaches only the requested taxonomy with syncTermsOf', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $category = termService()->create(termPayload());
    $tag = tagTerm('Tag', 'tag');

    $post->syncTerms([$category, $tag]);
    $post->syncTermsOf('category', []);

    expect($post->hasTerm($category))->toBeFalse()
        ->and($post->hasTerm($tag))->toBeTrue()
        ->and($post->terms()->count())->toBe(1);
});

it('rejects a term from another taxonomy in syncTermsOf', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $category = termService()->create(termPayload());

    $post->syncTermsOf('tag', [$category]);
})->throws(AssignmentNotAllowedException::class, 'does not belong to taxonomy');

it('rejects an unknown taxonomy in syncTermsOf', function () {
    $post = Post::query()->create(['title' => 'Post']);

    $post->syncTermsOf('missing', []);
})->throws(TaxonomyNotFoundException::class, 'missing');

it('deduplicates repeated terms in a sync', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    $post->syncTerms([$first, $first, $second]);

    expect($post->terms()->count())->toBe(2);
});

it('rejects a disallowed model during sync without changing assignments', function () {
    $post = Post::query()->create(['title' => 'Post']);
    $current = termService()->create(termPayload(['name' => 'Current', 'slug' => 'current']));
    $target = termService()->create(termPayload(['name' => 'Target', 'slug' => 'target']));

    $post->attachTerm($current);

    config()->set('taxonomy.taxonomies.category.models', [Video::class]);

    $exception = null;

    try {
        $post->syncTerms([$target]);
    } catch (AssignmentNotAllowedException $caught) {
        $exception = $caught;
    }

    expect($exception)->toBeInstanceOf(AssignmentNotAllowedException::class)
        ->and($exception?->getMessage())->toContain('not allowed')
        ->and($post->hasTerm($current))->toBeTrue()
        ->and($post->hasTerm($target))->toBeFalse();
});
