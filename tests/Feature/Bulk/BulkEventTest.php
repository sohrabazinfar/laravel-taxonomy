<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use SohrabAzinfar\Taxonomy\Events\TermCreated;
use SohrabAzinfar\Taxonomy\Exceptions\InvalidTermException;
use SohrabAzinfar\Taxonomy\Models\Term;

it('defers bulk post events until an enclosing transaction commits', function () {
    $created = recordTaxonomyEvents([TermCreated::class]);

    DB::transaction(function () use ($created): void {
        bulkService()->createMany([
            ['taxonomy' => 'category', 'name' => 'Alpha', 'slug' => 'alpha'],
            ['taxonomy' => 'category', 'name' => 'Beta', 'slug' => 'beta'],
        ]);

        expect($created)->toHaveCount(0);
    });

    expect($created)->toHaveCount(2);
});

it('suppresses bulk post events when an enclosing transaction rolls back', function () {
    $created = recordTaxonomyEvents([TermCreated::class]);

    try {
        DB::transaction(function (): void {
            bulkService()->createMany([
                ['taxonomy' => 'category', 'name' => 'Alpha', 'slug' => 'alpha'],
            ]);

            throw new RuntimeException('rollback');
        });
    } catch (RuntimeException) {
        // Expected.
    }

    expect($created)->toHaveCount(0)
        ->and(Term::withTrashed()->count())->toBe(0);
});

it('dispatches post events for earlier successes in a non-atomic batch', function () {
    $created = recordTaxonomyEvents([TermCreated::class]);

    expect(fn () => bulkService()->createMany([
        ['taxonomy' => 'category', 'name' => 'Valid', 'slug' => 'valid'],
        ['taxonomy' => 'category', 'slug' => 'missing-name'],
    ]))->toThrow(InvalidTermException::class);

    expect($created)->toHaveCount(1);
});

it('suppresses post events for a failed atomic batch', function () {
    $created = recordTaxonomyEvents([TermCreated::class]);

    expect(fn () => bulkService()->createMany([
        ['taxonomy' => 'category', 'name' => 'Valid', 'slug' => 'valid'],
        ['taxonomy' => 'category', 'slug' => 'missing-name'],
    ], atomic: true))->toThrow(InvalidTermException::class);

    expect($created)->toHaveCount(0)
        ->and(Term::withTrashed()->count())->toBe(0);
});

it('propagates listener exceptions from bulk post events', function () {
    Event::listen(TermCreated::class, static function (): void {
        throw new RuntimeException('bulk listener failure');
    });

    expect(fn () => bulkService()->createMany([
        ['taxonomy' => 'category', 'name' => 'Alpha', 'slug' => 'alpha'],
    ]))->toThrow(RuntimeException::class, 'bulk listener failure');

    expect(Term::withTrashed()->count())->toBe(1);
});
