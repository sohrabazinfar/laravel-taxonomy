<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use SohrabAzinfar\Taxonomy\Exceptions\DuplicateNameException;
use SohrabAzinfar\Taxonomy\Exceptions\DuplicateSlugException;

it('allows duplicate names by default because name uniqueness is disabled', function () {
    $first = termService()->create(termPayload(['name' => 'News', 'slug' => 'news']));
    $second = termService()->create(termPayload(['name' => 'News', 'slug' => 'news-two']));

    expect($first->name)->toBe('News')
        ->and($second->name)->toBe('News');
});

it('rejects a manually supplied duplicate slug', function () {
    termService()->create(termPayload(['slug' => 'news']));

    termService()->create(termPayload(['slug' => 'news']));
})->throws(DuplicateSlugException::class, 'slug [news] already exists');

it('rejects a duplicate name when name uniqueness is enabled', function () {
    config()->set('taxonomy.taxonomies.category.unique.name', true);

    $payload = termPayload(['name' => 'News']);
    unset($payload['slug']);

    termService()->create($payload);
    termService()->create($payload);
})->throws(DuplicateNameException::class, 'name [News] already exists');

it('compares names case-insensitively', function () {
    config()->set('taxonomy.taxonomies.category.unique.name', true);

    $first = termPayload(['name' => 'News']);
    unset($first['slug']);

    $second = termPayload(['name' => 'news']);
    unset($second['slug']);

    termService()->create($first);
    termService()->create($second);
})->throws(DuplicateNameException::class, 'name [news] already exists');

it('allows the same name and slug in another language', function () {
    config()->set('taxonomy.languages', ['en', 'fa']);
    config()->set('taxonomy.taxonomies.category.languages', ['*']);
    config()->set('taxonomy.taxonomies.category.unique.name', true);

    $english = termService()->create(termPayload(['language' => 'en', 'slug' => 'news']));
    $persian = termService()->create(termPayload(['language' => 'fa', 'slug' => 'news']));

    expect($english->slug_key === $persian->slug_key)->toBeFalse();
});

it('excludes the term itself from uniqueness checks on update', function () {
    config()->set('taxonomy.taxonomies.category.unique.name', true);

    $term = termService()->create(termPayload(['name' => 'News', 'slug' => 'news']));

    $updated = termService()->update($term, ['name' => 'News', 'slug' => 'news']);

    expect($updated->name)->toBe('News')
        ->and($updated->slug)->toBe('news');
});

it('rejects an update that collides with another term name', function () {
    config()->set('taxonomy.taxonomies.category.unique.name', true);

    $first = termPayload(['name' => 'News']);
    unset($first['slug']);

    $second = termPayload(['name' => 'Sport']);
    unset($second['slug']);

    termService()->create($first);
    $other = termService()->create($second);

    termService()->update($other, ['name' => 'News']);
})->throws(DuplicateNameException::class, 'name [News] already exists');

it('allows duplicate slugs when slug uniqueness is disabled', function () {
    config()->set('taxonomy.taxonomies.category.unique.slug', false);

    $first = termService()->create(termPayload(['slug' => 'news']));
    $second = termService()->create(termPayload(['slug' => 'news']));

    expect($first->slug_key)->toBeNull()
        ->and($second->slug_key)->toBeNull();
});

it('keeps uniqueness keys null when the corresponding rule is disabled', function () {
    config()->set('taxonomy.taxonomies.category.unique.name', false);
    config()->set('taxonomy.taxonomies.category.unique.slug', false);

    $term = termService()->create(termPayload());

    expect($term->name_key)->toBeNull()
        ->and($term->slug_key)->toBeNull();
});

it('reserves the slug of a soft deleted term', function () {
    $term = termService()->create(termPayload(['slug' => 'news']));
    $term->delete();

    termService()->create(termPayload(['slug' => 'news']));
})->throws(DuplicateSlugException::class, 'slug [news] already exists');

it('enforces slug uniqueness at the database level', function () {
    $row = [
        'taxonomy' => 'category',
        'language' => 'en',
        'name' => 'First',
        'slug' => 'first',
        'status' => 'draft',
        'position' => 0,
        'name_key' => null,
        'slug_key' => str_repeat('a', 64),
        'created_at' => now(),
        'updated_at' => now(),
    ];

    DB::table('terms')->insert($row);

    DB::table('terms')->insert([...$row, 'name' => 'Second', 'slug' => 'second']);
})->throws(QueryException::class);
