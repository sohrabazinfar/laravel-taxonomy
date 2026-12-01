<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Enums\TermStatus;
use SohrabAzinfar\Taxonomy\Exceptions\InvalidParentException;
use SohrabAzinfar\Taxonomy\Exceptions\InvalidTermException;
use SohrabAzinfar\Taxonomy\Exceptions\TaxonomyNotFoundException;
use SohrabAzinfar\Taxonomy\Exceptions\TermNotFoundException;
use SohrabAzinfar\Taxonomy\Models\Term;

it('creates a term with the documented defaults', function () {
    $term = termService()->create(termPayload());

    expect($term->exists)->toBeTrue()
        ->and($term->id)->toBeInt()
        ->and($term->taxonomy)->toBe('category')
        ->and($term->language)->toBe('en')
        ->and($term->status)->toBe(TermStatus::Draft)
        ->and($term->position)->toBe(0)
        ->and($term->getRawOriginal('status'))->toBe('draft')
        ->and(Term::query()->count())->toBe(1);
});

it('creates a term with explicit status, position, and metadata', function () {
    $term = termService()->create(termPayload([
        'status' => 'published',
        'position' => 5,
        'meta' => ['color' => 'blue'],
        'published_at' => '2026-01-01 10:00:00',
    ]));

    expect($term->status)->toBe(TermStatus::Published)
        ->and($term->position)->toBe(5)
        ->and($term->meta)->toBe(['color' => 'blue'])
        ->and($term->published_at)->not->toBeNull();
});

it('rejects an unknown taxonomy type', function () {
    termService()->create(termPayload(['taxonomy' => 'unknown']));
})->throws(TaxonomyNotFoundException::class, 'unknown');

it('rejects a term without a name', function () {
    $payload = termPayload();
    unset($payload['name']);

    termService()->create($payload);
})->throws(InvalidTermException::class, 'name');

it('generates a slug from the name when omitted', function () {
    $payload = termPayload();
    unset($payload['slug']);

    $term = termService()->create($payload);

    expect($term->slug)->toBe('news');
});

it('rejects an unsupported status', function () {
    termService()->create(termPayload(['status' => 'bogus']));
})->throws(InvalidTermException::class, 'status');

it('creates a term under a valid parent in a hierarchical taxonomy', function () {
    $parent = termService()->create(termPayload(['name' => 'Parent', 'slug' => 'parent']));

    $child = termService()->create(termPayload(['name' => 'Child', 'slug' => 'child', 'parent_id' => $parent->getKey()]));

    expect($child->parent_id)->toBe($parent->getKey())
        ->and($child->position)->toBe(0);
});

it('rejects a missing parent during creation', function () {
    termService()->create(termPayload(['parent_id' => 999]));
})->throws(InvalidParentException::class, 'was not found');

it('rejects unknown fields during creation', function () {
    termService()->create(termPayload(['unknown' => 'value']));
})->throws(InvalidTermException::class, 'not recognised');

it('rejects protected fields during creation', function () {
    termService()->create(termPayload(['id' => 99]));
})->throws(InvalidTermException::class, 'not recognised');

it('returns null when a term is not found', function () {
    expect(termService()->find(123))->toBeNull();
});

it('finds a term by identifier', function () {
    $term = termService()->create(termPayload());

    expect(termService()->find($term->id)?->is($term))->toBeTrue();
});

it('throws when a term is not found', function () {
    termService()->findOrFail(123);
})->throws(TermNotFoundException::class, '123');

it('does not find soft deleted terms by default', function () {
    $term = termService()->create(termPayload());
    $term->delete();

    expect(termService()->find($term->id))->toBeNull();
});

it('updates editable fields', function () {
    $term = termService()->create(termPayload());

    $updated = termService()->update($term, [
        'name' => 'Latest News',
        'slug' => 'latest-news',
        'description' => 'Updated',
        'meta' => ['color' => 'red'],
        'status' => 'published',
        'position' => 3,
    ]);

    expect($updated->name)->toBe('Latest News')
        ->and($updated->slug)->toBe('latest-news')
        ->and($updated->description)->toBe('Updated')
        ->and($updated->meta)->toBe(['color' => 'red'])
        ->and($updated->status)->toBe(TermStatus::Published)
        ->and($updated->position)->toBe(3)
        ->and($updated->fresh()?->name)->toBe('Latest News');
});

it('rejects changing the taxonomy after creation', function () {
    $term = termService()->create(termPayload());

    termService()->update($term, ['taxonomy' => 'tag']);
})->throws(InvalidTermException::class, 'cannot be changed after creation');

it('rejects changing the language after creation', function () {
    $term = termService()->create(termPayload());

    termService()->update($term, ['language' => 'fa']);
})->throws(InvalidTermException::class, 'cannot be changed after creation');

it('rejects parent_id during updates in this phase', function () {
    $term = termService()->create(termPayload());

    termService()->update($term, ['parent_id' => 1]);
})->throws(InvalidTermException::class, 'cannot be set in this phase');

it('rejects unknown fields during updates', function () {
    $term = termService()->create(termPayload());

    termService()->update($term, ['created_at' => '2020-01-01 00:00:00']);
})->throws(InvalidTermException::class, 'not recognised');

it('rejects invalid editable values during updates', function () {
    $term = termService()->create(termPayload());

    termService()->update($term, ['name' => '']);
})->throws(InvalidTermException::class, 'name');

it('does not persist any change when an update is rejected', function () {
    $term = termService()->create(termPayload());

    try {
        termService()->update($term, ['name' => 'Changed', 'language' => 'fa']);
    } catch (InvalidTermException) {
        // expected
    }

    expect($term->fresh()?->name)->toBe('News');
});
