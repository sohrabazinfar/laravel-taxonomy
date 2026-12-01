<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use SohrabAzinfar\Taxonomy\Enums\TermStatus;
use SohrabAzinfar\Taxonomy\Events\StatusChanged;
use SohrabAzinfar\Taxonomy\Models\Term;

it('publishes many terms and stamps the publication time', function () {
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    $published = bulkService()->publishMany([$first, $second]);

    expect($published)->toHaveCount(2)
        ->and(Term::query()->find($first->getKey())?->status)->toBe(TermStatus::Published)
        ->and(Term::query()->find($first->getKey())?->published_at)->not->toBeNull()
        ->and(Term::query()->find($second->getKey())?->status)->toBe(TermStatus::Published);
});

it('archives many terms and preserves the publication time', function () {
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first', 'status' => 'published']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second', 'status' => 'published']));

    $publishedAt = Term::query()->find($first->getKey())?->published_at?->toDateTimeString();

    $archived = bulkService()->archiveMany([$first, $second]);

    expect($archived)->toHaveCount(2)
        ->and(Term::query()->find($first->getKey())?->status)->toBe(TermStatus::Archived)
        ->and(Term::query()->find($first->getKey())?->archived_at)->not->toBeNull()
        ->and(Term::query()->find($first->getKey())?->published_at?->toDateTimeString())->toBe($publishedAt);
});

it('does not emit status events for idempotent bulk transitions', function () {
    $term = termService()->create(termPayload(['status' => 'published']));

    $publishedAt = Term::query()->find($term->getKey())?->published_at?->toDateTimeString();

    $changed = recordTaxonomyEvents([StatusChanged::class]);

    bulkService()->publishMany([$term]);

    expect($changed)->toHaveCount(0)
        ->and(Term::query()->find($term->getKey())?->published_at?->toDateTimeString())->toBe($publishedAt);
});

it('emits one status event per real transition', function () {
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    $changed = recordTaxonomyEvents([StatusChanged::class]);

    bulkService()->publishMany([$first, $second]);

    expect($changed)->toHaveCount(2);
});

it('leaves earlier transitions applied in a non-atomic batch', function () {
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    $changed = recordTaxonomyEvents([StatusChanged::class]);
    $shouldFail = true;

    Event::listen('eloquent.saving: '.Term::class, static function (Term $term) use (&$shouldFail): void {
        if ($shouldFail && $term->slug === 'second') {
            $shouldFail = false;

            throw new RuntimeException('forced failure');
        }
    });

    expect(fn () => bulkService()->publishMany([$first, $second]))
        ->toThrow(RuntimeException::class, 'forced failure');

    expect(Term::query()->find($first->getKey())?->status)->toBe(TermStatus::Published)
        ->and(Term::query()->find($second->getKey())?->status)->toBe(TermStatus::Draft)
        ->and($changed)->toHaveCount(1);
});

it('rolls back the whole transition batch in atomic mode', function () {
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    $changed = recordTaxonomyEvents([StatusChanged::class]);
    $shouldFail = true;

    Event::listen('eloquent.saving: '.Term::class, static function (Term $term) use (&$shouldFail): void {
        if ($shouldFail && $term->slug === 'second') {
            $shouldFail = false;

            throw new RuntimeException('forced failure');
        }
    });

    expect(fn () => bulkService()->publishMany([$first, $second], atomic: true))
        ->toThrow(RuntimeException::class, 'forced failure');

    expect(Term::query()->find($first->getKey())?->status)->toBe(TermStatus::Draft)
        ->and(Term::query()->find($second->getKey())?->status)->toBe(TermStatus::Draft)
        ->and($changed)->toHaveCount(0);
});
