<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Exceptions\InvalidTermException;

it('generates a slug from the term name', function () {
    $payload = termPayload(['name' => 'Latest News']);
    unset($payload['slug']);

    $term = termService()->create($payload);

    expect($term->slug)->toBe('latest-news');
});

it('appends deterministic numeric suffixes for generated collisions', function () {
    $payload = termPayload(['name' => 'News']);
    unset($payload['slug']);

    $first = termService()->create($payload);
    $second = termService()->create($payload);
    $third = termService()->create($payload);

    expect($first->slug)->toBe('news')
        ->and($second->slug)->toBe('news-2')
        ->and($third->slug)->toBe('news-3');
});

it('requires a slug when automatic generation is disabled', function () {
    config()->set('taxonomy.taxonomies.category.slug.generate', false);

    $payload = termPayload();
    unset($payload['slug']);

    termService()->create($payload);
})->throws(InvalidTermException::class, 'automatic slug generation is disabled');

it('accepts a manual slug when generation is disabled', function () {
    config()->set('taxonomy.taxonomies.category.slug.generate', false);

    $term = termService()->create(termPayload(['slug' => 'manual-slug']));

    expect($term->slug)->toBe('manual-slug');
});

it('uses a manual slug verbatim', function () {
    $term = termService()->create(termPayload(['slug' => 'custom-slug']));

    expect($term->slug)->toBe('custom-slug');
});

it('rejects a manual slug that does not match the allowed format', function () {
    termService()->create(termPayload(['slug' => 'Custom Slug']));
})->throws(InvalidTermException::class, 'lowercase letters, numbers, and single hyphens');

it('throws when a slug cannot be generated from the name', function () {
    $payload = termPayload(['name' => '!!!']);
    unset($payload['slug']);

    termService()->create($payload);
})->throws(InvalidTermException::class, 'Unable to generate a slug');

it('does not regenerate the slug when the name changes', function () {
    $term = termService()->create(termPayload(['name' => 'News', 'slug' => 'news']));

    $updated = termService()->update($term, ['name' => 'Latest News']);

    expect($updated->name)->toBe('Latest News')
        ->and($updated->slug)->toBe('news');
});

it('changes the slug only when explicitly supplied on update', function () {
    $term = termService()->create(termPayload());

    $updated = termService()->update($term, ['slug' => 'updated-slug']);

    expect($updated->slug)->toBe('updated-slug');
});
