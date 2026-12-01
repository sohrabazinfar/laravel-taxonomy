<?php

declare(strict_types=1);

use SohrabAzinfar\Taxonomy\Exceptions\InvalidMetadataException;
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;
use SohrabAzinfar\Taxonomy\Models\Term;

/**
 * Sort associative keys recursively so comparisons ignore JSON object member
 * order while list order and every value/type remain strictly compared.
 */
function normalizeMetadataJsonKeys(mixed $value): mixed
{
    if (! is_array($value)) {
        return $value;
    }

    $normalized = [];

    foreach ($value as $key => $item) {
        $normalized[$key] = normalizeMetadataJsonKeys($item);
    }

    if (! array_is_list($normalized)) {
        ksort($normalized);
    }

    return $normalized;
}

it('sets, reads, and lists metadata', function () {
    $term = termService()->create(termPayload());

    $updated = Taxonomy::setMeta($term, 'color', 'blue');

    expect($updated->meta)->toBe(['color' => 'blue'])
        ->and(Taxonomy::getMeta($updated, 'color'))->toBe('blue')
        ->and(Taxonomy::meta($updated))->toBe(['color' => 'blue'])
        ->and(Term::query()->find($term->getKey())?->meta)->toBe(['color' => 'blue']);
});

it('stores structured json compatible values including nested arrays and null', function () {
    $term = termService()->create(termPayload());

    Taxonomy::setMeta($term, 'layout', [
        'columns' => [1, 2, 3],
        'options' => ['wide' => true, 'ratio' => 1.5, 'note' => null],
    ]);

    $stored = Term::query()->find($term->getKey())?->meta;

    expect(normalizeMetadataJsonKeys($stored))->toBe(normalizeMetadataJsonKeys([
        'layout' => [
            'columns' => [1, 2, 3],
            'options' => ['wide' => true, 'ratio' => 1.5, 'note' => null],
        ],
    ]))
        ->and(data_get(Taxonomy::meta($term), 'layout.columns'))->toBe([1, 2, 3])
        ->and(data_get(Taxonomy::meta($term), 'layout.options.wide'))->toBeTrue()
        ->and(data_get(Taxonomy::meta($term), 'layout.options.ratio'))->toBe(1.5)
        ->and(data_get(Taxonomy::meta($term), 'layout.options.note'))->toBeNull();
});

it('overwrites and removes individual keys', function () {
    $term = termService()->create(termPayload());

    Taxonomy::setMeta($term, 'color', 'blue');
    Taxonomy::setMeta($term, 'size', 'large');
    Taxonomy::setMeta($term, 'color', 'red');

    expect(normalizeMetadataJsonKeys(Taxonomy::meta($term)))
        ->toBe(normalizeMetadataJsonKeys(['color' => 'red', 'size' => 'large']))
        ->and(Taxonomy::getMeta($term, 'color'))->toBe('red')
        ->and(Taxonomy::getMeta($term, 'size'))->toBe('large');

    Taxonomy::removeMeta($term, 'color');

    expect(Taxonomy::meta($term))->toBe(['size' => 'large'])
        ->and(Taxonomy::getMeta($term, 'color'))->toBeNull()
        ->and(Taxonomy::getMeta($term, 'color', 'fallback'))->toBe('fallback');
});

it('treats removing a missing key as a no-op', function () {
    $term = termService()->create(termPayload());

    Taxonomy::removeMeta($term, 'missing');

    expect(Taxonomy::meta($term))->toBe([]);
});

it('rejects an empty metadata key', function () {
    $term = termService()->create(termPayload());

    Taxonomy::setMeta($term, '   ', 'value');
})->throws(InvalidMetadataException::class, 'invalid');

it('rejects objects and resources', function () {
    $term = termService()->create(termPayload());

    Taxonomy::setMeta($term, 'object', new stdClass);
})->throws(InvalidMetadataException::class, 'stdClass');

it('rejects objects nested inside arrays', function () {
    $term = termService()->create(termPayload());

    Taxonomy::setMeta($term, 'nested', ['deep' => ['bad' => new stdClass]]);
})->throws(InvalidMetadataException::class, 'nested.deep.bad');

it('rejects non finite floats', function () {
    $term = termService()->create(termPayload());

    Taxonomy::setMeta($term, 'ratio', NAN);
})->throws(InvalidMetadataException::class, 'non-finite float');

it('rejects infinite floats', function () {
    $term = termService()->create(termPayload());

    Taxonomy::setMeta($term, 'ratio', INF);
})->throws(InvalidMetadataException::class, 'non-finite float');

it('keeps metadata independent from status and soft deletes', function () {
    $term = termService()->create(termPayload());

    Taxonomy::setMeta($term, 'color', 'blue');
    Taxonomy::archive($term);

    expect(Taxonomy::getMeta($term, 'color'))->toBe('blue');

    Taxonomy::delete($term);

    expect(Term::query()->find($term->getKey()))->toBeNull()
        ->and(Term::withTrashed()->find($term->getKey())?->meta)->toBe(['color' => 'blue']);
});
