<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Support\SlugGenerator;

function slugGenerator(): SlugGenerator
{
    return new SlugGenerator;
}

it('generates a slug from a name using the resolved language', function () {
    expect(slugGenerator()->fromName('Hello World', 'en'))->toBe('hello-world');
});

it('returns an empty slug when nothing sluggable remains', function () {
    expect(slugGenerator()->fromName('!!!', 'en'))->toBe('');
});

it('accepts valid manual slugs', function (string $slug) {
    expect(slugGenerator()->isValidManual($slug))->toBeTrue();
})->with(['news', 'news-2', 'a', '2026-news']);

it('rejects invalid manual slugs', function (string $slug) {
    expect(slugGenerator()->isValidManual($slug))->toBeFalse();
})->with(['News', 'news_2', '-news', 'news-', 'news--2', 'news 2', '']);
