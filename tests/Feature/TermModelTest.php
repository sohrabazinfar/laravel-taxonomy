<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use SohrabAzinfar\Taxonomy\Enums\TermStatus;
use SohrabAzinfar\Taxonomy\Models\Term;

/**
 * @param  array<string, mixed>  $attributes
 */
function makeTerm(array $attributes = []): Term
{
    return Term::query()->forceCreate([
        'taxonomy' => 'category',
        'language' => 'en',
        'name' => 'News',
        'slug' => 'news',
        'status' => 'draft',
        'position' => 0,
        ...$attributes,
    ]);
}

it('casts term attributes', function () {
    $term = makeTerm([
        'meta' => ['color' => 'blue'],
        'status' => 'published',
        'published_at' => '2026-01-01 10:00:00',
    ]);

    $fresh = $term->fresh();

    expect($fresh)->not->toBeNull()
        ->and($fresh->status)->toBe(TermStatus::Published)
        ->and($fresh->meta)->toBe(['color' => 'blue'])
        ->and($fresh->position)->toBe(0)
        ->and($fresh->published_at)->toBeInstanceOf(Carbon::class)
        ->and($fresh->getRawOriginal('status'))->toBe('published');
});

it('exposes the term status values', function () {
    expect(TermStatus::values())->toBe(['draft', 'published', 'archived']);
});

it('soft deletes a term without removing the row', function () {
    $term = makeTerm();

    $term->delete();

    expect($term->trashed())->toBeTrue()
        ->and($term->getRawOriginal('deleted_at'))->not->toBeNull()
        ->and(Term::query()->find($term->getKey()))->toBeNull()
        ->and(Term::withTrashed()->find($term->getKey()))->not->toBeNull();
});

it('restores a soft deleted term', function () {
    $term = makeTerm();
    $term->delete();

    $term->restore();

    expect($term->trashed())->toBeFalse()
        ->and(Term::query()->find($term->getKey()))->not->toBeNull();
});

it('force deletes a term permanently', function () {
    $term = makeTerm();

    $term->forceDelete();

    expect(Term::withTrashed()->find($term->getKey()))->toBeNull()
        ->and(Term::withTrashed()->count())->toBe(0);
});

it('soft deletes a parent without violating the self referencing foreign key', function () {
    $parent = makeTerm();
    $child = makeTerm(['parent_id' => $parent->getKey()]);

    $parent->delete();

    expect($parent->trashed())->toBeTrue()
        ->and(Term::withTrashed()->find($parent->getKey()))->not->toBeNull()
        ->and($child->fresh()?->parent_id)->toBe($parent->getKey());
});

it('prevents permanently deleting a term that still has children', function () {
    $parent = makeTerm();
    makeTerm(['parent_id' => $parent->getKey()]);

    expect(fn () => $parent->forceDelete())
        ->toThrow(QueryException::class);
});
