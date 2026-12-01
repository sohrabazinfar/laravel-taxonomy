<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\Tests\Support\Models\Post;

/**
 * Sort associative keys recursively so comparisons ignore JSON object member
 * order while list order and every value/type remain strictly compared.
 */
function normalizePortableMetadataJsonKeys(mixed $value): mixed
{
    if (! is_array($value)) {
        return $value;
    }

    $normalized = [];

    foreach ($value as $key => $item) {
        $normalized[$key] = normalizePortableMetadataJsonKeys($item);
    }

    if (! array_is_list($normalized)) {
        ksort($normalized);
    }

    return $normalized;
}

it('filters whole-number float metadata values', function () {
    $whole = termService()->create(termPayload([
        'name' => 'Whole',
        'slug' => 'whole',
        'meta' => ['ratio' => 2.0],
    ]));

    termService()->create(termPayload([
        'name' => 'Other',
        'slug' => 'other',
        'meta' => ['ratio' => 2.5],
    ]));

    expect(Taxonomy::terms('category')->whereMeta('ratio', 2.0)->pluck('id')->all())
        ->toBe([$whole->getKey()]);
});

it('emits a row lock for single assignment on server databases', function () {
    config()->set('taxonomy.taxonomies.category.assignment', 'single');

    $post = Post::query()->create(['title' => 'Post']);
    $term = termService()->create(termPayload());

    $connection = DB::connection();
    $connection->enableQueryLog();
    $connection->flushQueryLog();

    $post->attachTerm($term);

    $queries = array_map(
        static fn (array $entry): string => mb_strtolower((string) $entry['query']),
        $connection->getQueryLog(),
    );

    $connection->disableQueryLog();

    $locked = array_filter($queries, static fn (string $query): bool => str_contains($query, 'for update')) !== [];

    if ($connection->getDriverName() === 'sqlite') {
        expect($locked)->toBeFalse();
    } else {
        expect($locked)->toBeTrue();
    }

    expect(Term::query()->find($term->getKey()))->not->toBeNull();
});

it('round-trips structured metadata regardless of json object key order', function () {
    $term = termService()->create(termPayload());

    Taxonomy::setMeta($term, 'theme', [
        'colors' => ['primary' => '#111111', 'secondary' => '#222222'],
        'flags' => ['featured' => false, 'visible' => true],
        'ratings' => [5, 4.5, 3],
        'nested' => ['level' => 2, 'tags' => ['alpha', 'beta']],
        'note' => null,
    ]);

    $stored = Term::query()->find($term->getKey())?->meta;

    $expected = [
        'theme' => [
            'colors' => ['primary' => '#111111', 'secondary' => '#222222'],
            'flags' => ['featured' => false, 'visible' => true],
            'ratings' => [5, 4.5, 3],
            'nested' => ['level' => 2, 'tags' => ['alpha', 'beta']],
            'note' => null,
        ],
    ];

    expect(normalizePortableMetadataJsonKeys($stored))
        ->toBe(normalizePortableMetadataJsonKeys($expected))
        ->and(data_get(Taxonomy::meta($term), 'theme.colors.primary'))->toBe('#111111')
        ->and(data_get(Taxonomy::meta($term), 'theme.colors.secondary'))->toBe('#222222')
        ->and(data_get(Taxonomy::meta($term), 'theme.flags.featured'))->toBeFalse()
        ->and(data_get(Taxonomy::meta($term), 'theme.flags.visible'))->toBeTrue()
        ->and(data_get(Taxonomy::meta($term), 'theme.ratings'))->toBe([5, 4.5, 3])
        ->and(data_get(Taxonomy::meta($term), 'theme.nested.level'))->toBe(2)
        ->and(data_get(Taxonomy::meta($term), 'theme.nested.tags'))->toBe(['alpha', 'beta'])
        ->and(data_get(Taxonomy::meta($term), 'theme.note'))->toBeNull();
});
