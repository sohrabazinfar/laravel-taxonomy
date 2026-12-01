<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Models\Term;

it('creates a draft term without lifecycle timestamps', function () {
    $term = termService()->create(termPayload());

    expect($term->published_at)->toBeNull()
        ->and($term->archived_at)->toBeNull();
});

it('stamps published_at when creating a published term', function () {
    $term = termService()->create(termPayload(['status' => 'published']));

    expect($term->published_at)->not->toBeNull()
        ->and($term->archived_at)->toBeNull();
});

it('stamps archived_at when creating an archived term', function () {
    $term = termService()->create(termPayload(['status' => 'archived']));

    expect($term->archived_at)->not->toBeNull()
        ->and($term->published_at)->toBeNull();
});

it('preserves explicit lifecycle timestamps on creation', function () {
    $term = termService()->create(termPayload([
        'status' => 'published',
        'published_at' => '2026-01-01 10:00:00',
    ]));

    expect($term->published_at?->toDateTimeString())->toBe('2026-01-01 10:00:00');
});

it('stamps published_at when a draft term is updated to published', function () {
    $term = termService()->create(termPayload());

    termService()->update($term, ['status' => 'published']);

    $fresh = Term::query()->find($term->getKey());

    expect($fresh?->published_at)->not->toBeNull()
        ->and($fresh?->archived_at)->toBeNull();
});

it('preserves the publication timestamp when an update republishes', function () {
    $term = termService()->create(termPayload(['status' => 'published']));
    $first = Term::query()->find($term->getKey())?->published_at?->toDateTimeString();

    termService()->update($term, ['status' => 'published']);

    expect(Term::query()->find($term->getKey())?->published_at?->toDateTimeString())->toBe($first);
});

it('stamps archived_at and keeps published_at when updating to archived', function () {
    $term = termService()->create(termPayload(['status' => 'published']));
    $publishedAt = Term::query()->find($term->getKey())?->published_at?->toDateTimeString();

    termService()->update($term, ['status' => 'archived']);

    $fresh = Term::query()->find($term->getKey());

    expect($fresh?->archived_at)->not->toBeNull()
        ->and($fresh?->published_at?->toDateTimeString())->toBe($publishedAt);
});

it('clears archived_at when updating an archived term to published', function () {
    $term = termService()->create(termPayload(['status' => 'archived']));

    expect(Term::query()->find($term->getKey())?->archived_at)->not->toBeNull();

    termService()->update($term, ['status' => 'published']);

    $fresh = Term::query()->find($term->getKey());

    expect($fresh?->archived_at)->toBeNull()
        ->and($fresh?->published_at)->not->toBeNull();
});

it('leaves lifecycle timestamps untouched when updating to draft', function () {
    $term = termService()->create(termPayload(['status' => 'published']));
    $publishedAt = Term::query()->find($term->getKey())?->published_at?->toDateTimeString();

    termService()->update($term, ['status' => 'draft']);

    $fresh = Term::query()->find($term->getKey());

    expect($fresh?->published_at?->toDateTimeString())->toBe($publishedAt)
        ->and($fresh?->archived_at)->toBeNull();
});

it('preserves explicit lifecycle timestamps on update', function () {
    $term = termService()->create(termPayload());

    termService()->update($term, [
        'status' => 'archived',
        'archived_at' => '2026-03-03 12:00:00',
    ]);

    expect(Term::query()->find($term->getKey())?->archived_at?->toDateTimeString())
        ->toBe('2026-03-03 12:00:00');
});
