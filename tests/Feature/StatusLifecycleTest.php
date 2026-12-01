<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Enums\TermStatus;
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;
use SohrabAzinfar\Taxonomy\Models\Term;

it('publishes a draft term and stamps the publication time', function () {
    $term = termService()->create(termPayload());

    Taxonomy::publish($term);

    $fresh = Term::query()->find($term->getKey());

    expect($fresh?->status)->toBe(TermStatus::Published)
        ->and($fresh?->published_at)->not->toBeNull()
        ->and($fresh?->archived_at)->toBeNull();
});

it('preserves the publication timestamp when publishing again', function () {
    $term = termService()->create(termPayload());

    Taxonomy::publish($term);
    $first = Term::query()->find($term->getKey())?->published_at?->toDateTimeString();

    Taxonomy::publish($term);
    $second = Term::query()->find($term->getKey())?->published_at?->toDateTimeString();

    expect($second)->toBe($first);
});

it('archives a term and stamps the archive time', function () {
    $term = termService()->create(termPayload());

    Taxonomy::archive($term);

    $fresh = Term::query()->find($term->getKey());

    expect($fresh?->status)->toBe(TermStatus::Archived)
        ->and($fresh?->archived_at)->not->toBeNull();
});

it('preserves the archive timestamp when archiving again', function () {
    $term = termService()->create(termPayload());

    Taxonomy::archive($term);
    $first = Term::query()->find($term->getKey())?->archived_at?->toDateTimeString();

    Taxonomy::archive($term);
    $second = Term::query()->find($term->getKey())?->archived_at?->toDateTimeString();

    expect($second)->toBe($first);
});

it('keeps the publication timestamp when archiving a published term', function () {
    $term = termService()->create(termPayload(['status' => 'published']));

    $publishedAt = Term::query()->find($term->getKey())?->published_at?->toDateTimeString();

    Taxonomy::archive($term);

    $fresh = Term::query()->find($term->getKey());

    expect($fresh?->published_at?->toDateTimeString())->toBe($publishedAt)
        ->and($fresh?->archived_at)->not->toBeNull();
});

it('clears the archive timestamp when publishing an archived term', function () {
    $term = termService()->create(termPayload(['status' => 'archived']));

    expect(Term::query()->find($term->getKey())?->archived_at)->not->toBeNull();

    Taxonomy::publish($term);

    $fresh = Term::query()->find($term->getKey());

    expect($fresh?->status)->toBe(TermStatus::Published)
        ->and($fresh?->archived_at)->toBeNull()
        ->and($fresh?->published_at)->not->toBeNull();
});

it('keeps archiving independent from soft deletes', function () {
    $term = termService()->create(termPayload());

    Taxonomy::archive($term);

    expect(Term::query()->find($term->getKey()))->not->toBeNull()
        ->and(Term::query()->find($term->getKey())?->trashed())->toBeFalse();

    Taxonomy::delete($term);

    $trashed = Term::withTrashed()->find($term->getKey());

    expect($trashed?->trashed())->toBeTrue()
        ->and($trashed?->status)->toBe(TermStatus::Archived)
        ->and($trashed?->archived_at)->not->toBeNull();
});

it('keeps status and archive timestamp when restoring a term', function () {
    $term = termService()->create(termPayload());
    Taxonomy::archive($term);
    $archivedAt = Term::withTrashed()->find($term->getKey())?->archived_at?->toDateTimeString();

    Taxonomy::delete($term);
    Taxonomy::restore($term);

    $fresh = Term::query()->find($term->getKey());

    expect($fresh?->status)->toBe(TermStatus::Archived)
        ->and($fresh?->archived_at?->toDateTimeString())->toBe($archivedAt);
});

it('reflects lifecycle changes through status query helpers', function () {
    $term = termService()->create(termPayload());

    Taxonomy::publish($term);

    expect(Taxonomy::terms('category')->published()->pluck('id')->all())->toBe([$term->getKey()])
        ->and(Taxonomy::terms('category')->draft()->get())->toBeEmpty();

    Taxonomy::archive($term);

    expect(Taxonomy::terms('category')->archived()->pluck('id')->all())->toBe([$term->getKey()])
        ->and(Taxonomy::terms('category')->published()->get())->toBeEmpty();
});
