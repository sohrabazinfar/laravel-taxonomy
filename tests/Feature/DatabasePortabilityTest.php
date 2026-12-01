<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\Tests\Support\Models\Post;

it('filters whole-number float metadata values', function () {
    $whole = termService()->create(termPayload([
        'name' => 'Whole',
        'slug' => 'whole',
        'meta' => ['ratio' => 2.0],
    ]));

    termService()->create(termPayload([
        'name' => 'Other',
        'slug' => 'other',
        'meta' => ['ratio' => 2.5],
    ]));

    expect(Taxonomy::terms('category')->whereMeta('ratio', 2.0)->pluck('id')->all())
        ->toBe([$whole->getKey()]);
});

it('emits a row lock for single assignment on server databases', function () {
    config()->set('taxonomy.taxonomies.category.assignment', 'single');

    $post = Post::query()->create(['title' => 'Post']);
    $term = termService()->create(termPayload());

    $connection = DB::connection();
    $connection->enableQueryLog();
    $connection->flushQueryLog();

    $post->attachTerm($term);

    $queries = array_map(
        static fn (array $entry): string => mb_strtolower((string) $entry['query']),
        $connection->getQueryLog(),
    );

    $connection->disableQueryLog();

    $locked = array_filter($queries, static fn (string $query): bool => str_contains($query, 'for update')) !== [];

    if ($connection->getDriverName() === 'sqlite') {
        expect($locked)->toBeFalse();
    } else {
        expect($locked)->toBeTrue();
    }

    expect(Term::query()->find($term->getKey()))->not->toBeNull();
});
