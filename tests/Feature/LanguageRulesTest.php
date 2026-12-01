<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Exceptions\InvalidLanguageException;
use SohrabAzinfar\Taxonomy\Exceptions\InvalidTermException;

it('applies the configured default language when omitted', function () {
    $payload = termPayload();
    unset($payload['language']);

    $term = termService()->create($payload);

    expect($term->language)->toBe('en');
});

it('accepts an explicitly allowed language', function () {
    $term = termService()->create(termPayload(['language' => 'en']));

    expect($term->language)->toBe('en');
});

it('rejects a language that is not globally configured', function () {
    termService()->create(termPayload(['language' => 'de']));
})->throws(InvalidLanguageException::class, 'Language [de] is not allowed');

it('rejects a language outside the taxonomy subset', function () {
    config()->set('taxonomy.languages', ['en', 'fa']);
    config()->set('taxonomy.taxonomies.category.languages', ['en']);

    termService()->create(termPayload(['language' => 'fa']));
})->throws(InvalidLanguageException::class, 'Language [fa] is not allowed');

it('inherits all global languages through the wildcard', function () {
    config()->set('taxonomy.languages', ['en', 'fa']);
    config()->set('taxonomy.taxonomies.category.languages', ['*']);

    $term = termService()->create(termPayload(['language' => 'fa']));

    expect($term->language)->toBe('fa');
});

it('rejects the implicit default language when the taxonomy does not allow it', function () {
    config()->set('taxonomy.languages', ['en', 'fa']);
    config()->set('taxonomy.default_language', 'fa');
    config()->set('taxonomy.taxonomies.category.languages', ['en']);

    $payload = termPayload();
    unset($payload['language']);

    termService()->create($payload);
})->throws(InvalidLanguageException::class, 'default language [fa] is not allowed');

it('rejects an empty language string instead of falling back', function () {
    termService()->create(termPayload(['language' => '']));
})->throws(InvalidLanguageException::class, 'Language [] is not allowed');

it('keeps language immutable after creation', function () {
    $term = termService()->create(termPayload());

    termService()->update($term, ['language' => 'fa']);
})->throws(InvalidTermException::class, 'cannot be changed after creation');
