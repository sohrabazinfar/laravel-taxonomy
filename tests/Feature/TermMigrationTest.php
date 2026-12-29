<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

/**
 * @param  list<string>  $columns
 */
function hasIndex(string $table, array $columns, bool $unique = false): bool
{
    foreach (Schema::getIndexes($table) as $index) {
        /** @var array{name: string, columns: list<string>, type: string, unique: bool, primary: bool} $index */
        if ($index['columns'] === $columns && $index['unique'] === $unique) {
            return true;
        }
    }

    return false;
}

it('loads the package migrations through the service provider', function () {
    expect(Schema::hasTable('terms'))->toBeTrue()
        ->and(Schema::hasTable('termables'))->toBeTrue();
});

it('creates the terms table with the specified columns', function () {
    expect(Schema::hasColumns('terms', [
        'id',
        'taxonomy',
        'language',
        'parent_id',
        'name',
        'slug',
        'description',
        'meta',
        'status',
        'position',
        'published_at',
        'archived_at',
        'created_at',
        'updated_at',
        'deleted_at',
    ]))->toBeTrue();
});

it('creates the termables polymorphic pivot table', function () {
    expect(Schema::hasColumns('termables', [
        'term_id',
        'termable_type',
        'termable_id',
    ]))->toBeTrue();
});

it('creates the documented terms indexes', function (array $columns) {
    expect(hasIndex('terms', $columns))->toBeTrue();
})->with([
    'taxonomy + language' => [['taxonomy', 'language']],
    'taxonomy + language + status' => [['taxonomy', 'language', 'status']],
    'taxonomy + language + parent' => [['taxonomy', 'language', 'parent_id']],
    'taxonomy + language + slug' => [['taxonomy', 'language', 'slug']],
    'taxonomy + language + name' => [['taxonomy', 'language', 'name']],
    'parent lookup' => [['parent_id']],
]);

it('creates the polymorphic pivot indexes and uniqueness constraint', function () {
    expect(hasIndex('termables', ['termable_type', 'termable_id']))->toBeTrue()
        ->and(hasIndex('termables', ['term_id', 'termable_type', 'termable_id'], unique: true))->toBeTrue();
});

it('adds the uniqueness key columns and unique indexes', function () {
    expect(Schema::hasColumns('terms', ['name_key', 'slug_key']))->toBeTrue()
        ->and(hasIndex('terms', ['name_key'], unique: true))->toBeTrue()
        ->and(hasIndex('terms', ['slug_key'], unique: true))->toBeTrue();
});

it('rolls the migrations back and re-applies them', function () {
    Artisan::call('migrate:rollback');

    expect(Schema::hasTable('termables'))->toBeFalse()
        ->and(Schema::hasTable('terms'))->toBeFalse();

    Schema::dropIfExists('media');

    Artisan::call('migrate');

    expect(Schema::hasTable('terms'))->toBeTrue()
        ->and(Schema::hasTable('termables'))->toBeTrue();
});
