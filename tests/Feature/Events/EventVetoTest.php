<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use SohrabAzinfar\Taxonomy\Events\TermCreated;
use SohrabAzinfar\Taxonomy\Events\TermCreating;
use SohrabAzinfar\Taxonomy\Events\TermDeleted;
use SohrabAzinfar\Taxonomy\Events\TermDeleting;
use SohrabAzinfar\Taxonomy\Events\TermUpdated;
use SohrabAzinfar\Taxonomy\Events\TermUpdating;
use SohrabAzinfar\Taxonomy\Exceptions\OperationVetoedException;
use SohrabAzinfar\Taxonomy\Models\Term;

it('vetoes term creation before persisting', function () {
    Event::listen(TermCreating::class, static function (TermCreating $event): void {
        $event->cancel();
    });

    $created = recordTaxonomyEvents([TermCreated::class]);

    expect(fn () => termService()->create(termPayload()))
        ->toThrow(OperationVetoedException::class);

    expect(Term::withTrashed()->count())->toBe(0)
        ->and($created)->toHaveCount(0);
});

it('vetoes term updates before changing the term', function () {
    $term = termService()->create(termPayload());

    Event::listen(TermUpdating::class, static function (TermUpdating $event): void {
        $event->cancel();
    });

    $updated = recordTaxonomyEvents([TermUpdated::class]);

    expect(fn () => termService()->update($term, ['name' => 'Changed']))
        ->toThrow(OperationVetoedException::class);

    expect(Term::query()->find($term->getKey())?->name)->toBe('News')
        ->and($updated)->toHaveCount(0);
});

it('vetoes soft deletion before changing the term', function () {
    $term = termService()->create(termPayload());

    Event::listen(TermDeleting::class, static function (TermDeleting $event): void {
        $event->cancel();
    });

    $deleted = recordTaxonomyEvents([TermDeleted::class]);

    expect(fn () => deletionService()->delete($term))
        ->toThrow(OperationVetoedException::class);

    expect(Term::query()->find($term->getKey()))->not->toBeNull()
        ->and($deleted)->toHaveCount(0);
});

it('vetoes force deletion and exposes the force flag', function () {
    $term = termService()->create(termPayload());

    $forceFlags = [];

    Event::listen(TermDeleting::class, static function (TermDeleting $event) use (&$forceFlags): void {
        $forceFlags[] = $event->force;
        $event->cancel();
    });

    $deleted = recordTaxonomyEvents([TermDeleted::class]);

    expect(fn () => deletionService()->forceDelete($term))
        ->toThrow(OperationVetoedException::class);

    expect($forceFlags)->toBe([true])
        ->and(Term::query()->find($term->getKey()))->not->toBeNull()
        ->and($deleted)->toHaveCount(0);
});

it('propagates listener exceptions from pre-operation events', function () {
    Event::listen(TermCreating::class, static function (): void {
        throw new RuntimeException('listener failure');
    });

    expect(fn () => termService()->create(termPayload()))
        ->toThrow(RuntimeException::class, 'listener failure');

    expect(Term::withTrashed()->count())->toBe(0);
});

it('propagates listener exceptions from post-operation events', function () {
    Event::listen(TermCreated::class, static function (): void {
        throw new RuntimeException('listener failure');
    });

    expect(fn () => termService()->create(termPayload()))
        ->toThrow(RuntimeException::class, 'listener failure');

    expect(Term::withTrashed()->count())->toBe(1);
});
