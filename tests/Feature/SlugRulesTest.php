<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Exceptions\DuplicateSlugException;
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

it('generates native unicode slugs for multilingual names', function () {
    $cases = [
        ['گردشگری ایران', 'گردشگری-ایران'],
        ['سفر به ایران ۱۴۰۵', 'سفر-به-ایران-۱۴۰۵'],
        ['السياحة في إيران', 'السياحة-في-إيران'],
        ['أخبار إيران', 'أخبار-إيران'],
        ['תיירות באיראן', 'תיירות-באיראן'],
        ['Новости России', 'новости-россии'],
        ['Hello World', 'hello-world'],
        ['سفر به ایران 2026', 'سفر-به-ایران-2026'],
    ];

    foreach ($cases as [$name, $expected]) {
        $payload = termPayload(['name' => $name]);
        unset($payload['slug']);

        expect(termService()->create($payload)->slug)->toBe($expected);
    }
});

it('appends numeric suffixes to duplicate unicode generated slugs', function () {
    $payload = termPayload(['name' => 'گردشگری ایران']);
    unset($payload['slug']);

    $first = termService()->create($payload);
    $second = termService()->create($payload);
    $third = termService()->create($payload);

    expect($first->slug)->toBe('گردشگری-ایران')
        ->and($second->slug)->toBe('گردشگری-ایران-2')
        ->and($third->slug)->toBe('گردشگری-ایران-3');
});

it('normalizes and accepts manually supplied unicode slugs', function () {
    $upper = termService()->create(termPayload([
        'name' => 'Новости',
        'slug' => 'НОВОСТИ',
    ]));

    $normalized = termService()->create(termPayload([
        'name' => 'أخبار',
        'slug' => "أَخبار-سلام\u{200C}دنیا",
    ]));

    expect($upper->slug)->toBe('новости')
        ->and($normalized->slug)->toBe('أخبار-سلام-دنیا');
});

it('rejects duplicate manually supplied unicode slugs', function () {
    termService()->create(termPayload(['name' => 'أخبار', 'slug' => 'أخبار-إيران']));

    termService()->create(termPayload(['name' => 'أخبار أخرى', 'slug' => 'أخبار-إيران']));
})->throws(DuplicateSlugException::class, 'slug [أخبار-إيران] already exists');

it('rejects manually supplied slugs with invalid separators or characters', function (string $slug) {
    termService()->create(termPayload(['slug' => $slug]));
})->with(['Custom Slug', 'bad_slug', '-news', 'news-', 'news--2', '!!!', 'گردشگری ایران'])
    ->throws(InvalidTermException::class, 'slug');

it('throws when a multilingual name cannot produce a slug', function (string $name) {
    $payload = termPayload(['name' => $name]);
    unset($payload['slug']);

    termService()->create($payload);
})->with([
    'punctuation' => ['!!!...???'],
    'arabic diacritics' => ["\u{064E}\u{064F}"],
    'zero width' => ["\u{200C}\u{200B}"],
])->throws(InvalidTermException::class, 'Unable to generate a slug');

it('does not regenerate an existing unicode slug when the name changes', function () {
    $payload = termPayload(['name' => 'گردشگری ایران']);
    unset($payload['slug']);

    $term = termService()->create($payload);
    $updated = termService()->update($term, ['name' => 'سفر به ایران']);

    expect($updated->name)->toBe('سفر به ایران')
        ->and($updated->slug)->toBe('گردشگری-ایران');
});

it('normalizes an explicitly supplied unicode slug on update', function () {
    $term = termService()->create(termPayload(['name' => 'News', 'slug' => 'news']));

    $updated = termService()->update($term, ['slug' => 'НОВОСТИ']);

    expect($updated->slug)->toBe('новости');
});

it('allows the same unicode slug in another language', function () {
    config()->set('taxonomy.languages', ['en', 'fa']);
    config()->set('taxonomy.taxonomies.category.languages', ['*']);

    $english = termService()->create(termPayload(['language' => 'en', 'slug' => 'گردشگری-ایران']));
    $persian = termService()->create(termPayload(['language' => 'fa', 'slug' => 'گردشگری-ایران']));

    expect($english->slug)->toBe('گردشگری-ایران')
        ->and($persian->slug)->toBe('گردشگری-ایران')
        ->and($english->slug_key === $persian->slug_key)->toBeFalse();
});
