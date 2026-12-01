<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use SohrabAzinfar\Taxonomy\Enums\TermStatus;
use SohrabAzinfar\Taxonomy\Events\StatusChanged;
use SohrabAzinfar\Taxonomy\Events\TermCreated;
use SohrabAzinfar\Taxonomy\Events\TermCreating;
use SohrabAzinfar\Taxonomy\Events\TermUpdated;
use SohrabAzinfar\Taxonomy\Events\TermUpdating;
use SohrabAzinfar\Taxonomy\Exceptions\InvalidTermException;
use SohrabAzinfar\Taxonomy\Models\Term;

it('creates many terms with the documented defaults', function () {
    $terms = bulkService()->createMany([
        ['taxonomy' => 'category', 'name' => 'Alpha', 'slug' => 'alpha'],
        ['taxonomy' => 'category', 'name' => 'Beta', 'slug' => 'beta'],
    ]);

    expect($terms)->toHaveCount(2)
        ->and($terms[0])->toBeInstanceOf(Term::class)
        ->and($terms[0]->status)->toBe(TermStatus::Draft)
        ->and($terms[0]->language)->toBe('en')
        ->and($terms[1]->position)->toBe(1)
        ->and(Term::query()->count())->toBe(2);
});

it('treats an empty creation batch as a no-op', function () {
    expect(bulkService()->createMany([]))->toBe([])
        ->and(Term::withTrashed()->count())->toBe(0);
});

it('applies a shared attribute patch to many terms', function () {
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    $updated = bulkService()->updateMany([$first, $second], ['description' => 'Shared']);

    expect($updated)->toHaveCount(2)
        ->and(Term::query()->find($first->getKey())?->description)->toBe('Shared')
        ->and(Term::query()->find($second->getKey())?->description)->toBe('Shared');
});

it('treats an empty update batch as a no-op', function () {
    expect(bulkService()->updateMany([], ['description' => 'Shared']))->toBe([]);
});

it('rejects parent changes through bulk updates', function () {
    $term = termService()->create(termPayload());

    expect(fn () => bulkService()->updateMany([$term], ['parent_id' => null]))
        ->toThrow(InvalidTermException::class);
});

it('leaves earlier creations applied in a non-atomic batch', function () {
    expect(fn () => bulkService()->createMany([
        ['taxonomy' => 'category', 'name' => 'Valid', 'slug' => 'valid'],
        ['taxonomy' => 'category', 'slug' => 'missing-name'],
    ]))->toThrow(InvalidTermException::class);

    expect(Term::withTrashed()->count())->toBe(1);
});

it('rolls back the whole creation batch in atomic mode', function () {
    expect(fn () => bulkService()->createMany([
        ['taxonomy' => 'category', 'name' => 'Valid', 'slug' => 'valid'],
        ['taxonomy' => 'category', 'slug' => 'missing-name'],
    ], atomic: true))->toThrow(InvalidTermException::class);

    expect(Term::withTrashed()->count())->toBe(0);
});

it('leaves earlier updates applied in a non-atomic batch', function () {
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    $shouldFail = true;

    Event::listen('eloquent.saving: '.Term::class, static function (Term $term) use (&$shouldFail): void {
        if ($shouldFail && $term->slug === 'second') {
            $shouldFail = false;

            throw new RuntimeException('forced failure');
        }
    });

    expect(fn () => bulkService()->updateMany([$first, $second], ['description' => 'Shared']))
        ->toThrow(RuntimeException::class, 'forced failure');

    expect(Term::query()->find($first->getKey())?->description)->toBe('Shared')
        ->and(Term::query()->find($second->getKey())?->description)->toBeNull();
});

it('rolls back the whole update batch in atomic mode', function () {
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    $shouldFail = true;

    Event::listen('eloquent.saving: '.Term::class, static function (Term $term) use (&$shouldFail): void {
        if ($shouldFail && $term->slug === 'second') {
            $shouldFail = false;

            throw new RuntimeException('forced failure');
        }
    });

    expect(fn () => bulkService()->updateMany([$first, $second], ['description' => 'Shared'], atomic: true))
        ->toThrow(RuntimeException::class, 'forced failure');

    expect(Term::query()->find($first->getKey())?->description)->toBeNull()
        ->and(Term::query()->find($second->getKey())?->description)->toBeNull();
});

it('dispatches per-term creation events', function () {
    $creating = recordTaxonomyEvents([TermCreating::class]);
    $created = recordTaxonomyEvents([TermCreated::class]);

    bulkService()->createMany([
        ['taxonomy' => 'category', 'name' => 'Alpha', 'slug' => 'alpha'],
        ['taxonomy' => 'category', 'name' => 'Beta', 'slug' => 'beta'],
    ]);

    expect($creating)->toHaveCount(2)
        ->and($created)->toHaveCount(2);

    /** @var TermCreated $first */
    $first = $created[0];

    expect($first->term->name)->toBe('Alpha');
});

it('dispatches per-term update and status change events', function () {
    $first = termService()->create(termPayload(['name' => 'First', 'slug' => 'first']));
    $second = termService()->create(termPayload(['name' => 'Second', 'slug' => 'second']));

    $updating = recordTaxonomyEvents([TermUpdating::class]);
    $updated = recordTaxonomyEvents([TermUpdated::class]);
    $status = recordTaxonomyEvents([StatusChanged::class]);

    bulkService()->updateMany([$first, $second], ['status' => 'published']);

    expect($updating)->toHaveCount(2)
        ->and($updated)->toHaveCount(2)
        ->and($status)->toHaveCount(2)
        ->and(Term::query()->find($first->getKey())?->status)->toBe(TermStatus::Published)
        ->and(Term::query()->find($second->getKey())?->status)->toBe(TermStatus::Published);
});

it('deduplicates repeated identifiers in an update batch', function () {
    $term = termService()->create(termPayload());

    $updated = recordTaxonomyEvents([TermUpdated::class]);

    bulkService()->updateMany([$term, $term->getKey(), (string) $term->getKey()], ['description' => 'Once']);

    expect($updated)->toHaveCount(1);
});
