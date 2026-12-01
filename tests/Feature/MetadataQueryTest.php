<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Exceptions\InvalidQueryException;
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;

it('filters by string metadata values', function () {
    $blue = termService()->create(termPayload(['name' => 'Blue', 'slug' => 'blue', 'meta' => ['color' => 'blue']]));
    termService()->create(termPayload(['name' => 'Red', 'slug' => 'red', 'meta' => ['color' => 'red']]));
    termService()->create(termPayload(['name' => 'None', 'slug' => 'none']));

    expect(Taxonomy::terms('category')->whereMeta('color', 'blue')->pluck('id')->all())
        ->toBe([$blue->getKey()]);
});

it('filters by integer and float metadata values', function () {
    $five = termService()->create(termPayload(['name' => 'Five', 'slug' => 'five', 'meta' => ['count' => 5]]));
    termService()->create(termPayload(['name' => 'Ten', 'slug' => 'ten', 'meta' => ['count' => 10]]));

    $half = termService()->create(termPayload(['name' => 'Half', 'slug' => 'half', 'meta' => ['ratio' => 1.5]]));

    expect(Taxonomy::terms('category')->whereMeta('count', 5)->pluck('id')->all())->toBe([$five->getKey()])
        ->and(Taxonomy::terms('category')->whereMeta('ratio', 1.5)->pluck('id')->all())->toBe([$half->getKey()]);
});

it('filters by null metadata values and missing keys', function () {
    $explicit = termService()->create(termPayload(['name' => 'Explicit', 'slug' => 'explicit', 'meta' => ['color' => null]]));
    $missing = termService()->create(termPayload(['name' => 'Missing', 'slug' => 'missing', 'meta' => ['size' => 'large']]));
    termService()->create(termPayload(['name' => 'Set', 'slug' => 'set', 'meta' => ['color' => 'blue']]));

    expect(Taxonomy::terms('category')->whereMeta('color', null)->pluck('id')->all())
        ->toBe([$explicit->getKey(), $missing->getKey()]);
});

it('returns no rows for an unknown metadata key', function () {
    termService()->create(termPayload(['meta' => ['color' => 'blue']]));

    expect(Taxonomy::terms('category')->whereMeta('missing', 'value')->get())->toBeEmpty();
});

it('composes metadata filters with other filters', function () {
    $match = termService()->create(termPayload([
        'name' => 'Match',
        'slug' => 'match',
        'status' => 'published',
        'meta' => ['color' => 'blue'],
    ]));

    termService()->create(termPayload([
        'name' => 'Draft match',
        'slug' => 'draft-match',
        'meta' => ['color' => 'blue'],
    ]));

    termService()->create(termPayload([
        'name' => 'Published other',
        'slug' => 'published-other',
        'status' => 'published',
        'meta' => ['color' => 'red'],
    ]));

    expect(Taxonomy::terms('category')->whereMeta('color', 'blue')->published()->pluck('id')->all())
        ->toBe([$match->getKey()]);
});

it('excludes soft deleted terms from metadata filters unless trashed', function () {
    $term = termService()->create(termPayload(['meta' => ['color' => 'blue']]));

    deletionService()->delete($term);

    expect(Taxonomy::terms('category')->whereMeta('color', 'blue')->get())->toBeEmpty()
        ->and(Taxonomy::terms('category')->withTrashed()->whereMeta('color', 'blue')->pluck('id')->all())
        ->toBe([$term->getKey()]);
});

it('rejects boolean metadata filter values', function () {
    Taxonomy::terms('category')->whereMeta('featured', true)->get();
})->throws(InvalidQueryException::class, 'bool');

it('rejects array metadata filter values', function () {
    Taxonomy::terms('category')->whereMeta('tags', ['a', 'b'])->get();
})->throws(InvalidQueryException::class, 'array');

it('rejects metadata keys containing nested path characters', function (string $key) {
    Taxonomy::terms('category')->whereMeta($key, 'value')->get();
})->with(['nested.key', 'nested->key', 'nested[key]', ''])->throws(InvalidQueryException::class, 'invalid');
