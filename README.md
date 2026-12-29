# Laravel Taxonomy

A standalone Laravel package for configuration-defined Taxonomy Types and database-backed Terms, with hierarchies, languages, polymorphic assignments, metadata, lifecycle statuses, events, bulk operations, optional caching, and native Spatie Media Library integration.

- Composer: `sohrabazinfar/laravel-taxonomy`
- Namespace: `SohrabAzinfar\Taxonomy`
- PHP: 8.4+
- Laravel: 13+
- License: MIT

The package works in any Laravel application and makes no CMS-specific assumptions.

## Features

- Taxonomy Types declared in `config/taxonomy.php`; never stored in the database.
- Terms scoped to one taxonomy and one language, with independent collections and hierarchies per language.
- Optional adjacency-list hierarchy with roots, children, ancestors, descendants, breadcrumbs, depth, moves, and sibling reordering.
- Polymorphic many-to-many assignments through a contract and trait, with per-taxonomy `single`/`multiple` rules and optional model allowlists.
- Multilingual Unicode slug generation preserving Persian, Arabic, Hebrew, Cyrillic, Latin, and other native scripts.
- Eloquent-compatible query API with taxonomy, language, status, name, slug, parent, tree, ordering, pagination, and metadata filters.
- JSON-compatible metadata with set, get, remove, and filtering.
- Draft/published/archived statuses with publication and archive timestamps, plus soft deletes.
- Vetoable pre-operation events and after-commit post-operation events.
- Bulk create, update, delete, restore, publish, archive, attach, detach, and reorder, with optional atomic execution.
- Optional caching for hierarchy reads with per-taxonomy and global clearing.
- Native Spatie Laravel Media Library integration on the `Term` model: configurable collections, disks, MIME allowlists, conversions with configurable fit modes and crop positions, featured images, and deletion cleanup. `spatie/laravel-medialibrary` `^11.0` is a required dependency.
- Verified against SQLite, MySQL, MariaDB, and PostgreSQL.

## Requirements

- PHP 8.4 or newer.
- Laravel 13 or newer.
- MySQL, MariaDB, PostgreSQL, or SQLite.
- A Laravel cache store if caching is enabled.
- PHP extensions `ext-exif`, `ext-fileinfo`, `ext-json`, `ext-mbstring`, and `ext-zlib` for Spatie Media Library; `ext-gd` or `ext-imagick` when image conversions are configured.

## Installation

The package is not published on Packagist and has no tagged release. The repository is private, so install it from a local checkout with a Composer path repository:

```bash
git clone git@github.com:sohrabazinfar/laravel-taxonomy.git ../laravel-taxonomy
```

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "../laravel-taxonomy",
            "options": {
                "symlink": true,
                "versions": {
                    "sohrabazinfar/laravel-taxonomy": "1.0.0"
                }
            }
        }
    ],
    "require": {
        "sohrabazinfar/laravel-taxonomy": "^1.0"
    },
    "minimum-stability": "stable",
    "prefer-stable": true
}
```

```bash
composer update
php artisan vendor:publish --tag=taxonomy-config
php artisan vendor:publish --provider="Spatie\MediaLibrary\MediaLibraryServiceProvider" --tag="medialibrary-migrations"
php artisan migrate
```

Composer installs `spatie/laravel-medialibrary` automatically. Spatie's migration is not run automatically by this package; publish and migrate it explicitly. Publish the media configuration with `php artisan vendor:publish --tag=taxonomy-media-config` when you need to change collections, disks, MIME allowlists, or conversions. When serving media from the local `public` disk, run `php artisan storage:link`.

See [docs/INSTALLATION.md](docs/INSTALLATION.md) for requirements, configuration publishing, migrations, and cache setup. See [docs/PRIVATE_DISTRIBUTION.md](docs/PRIVATE_DISTRIBUTION.md) for private installation, CI and production layouts, authentication, and versioning caveats.

## Media management

`SohrabAzinfar\Taxonomy\Models\Term` implements Spatie's `HasMedia` contract and uses `InteractsWithMedia`, so standard Spatie methods such as `$term->addMedia(...)` and `$term->getMedia(...)` work directly. Configuration in `config/taxonomy-media.php` defines collections, storage disks, MIME allowlists, and conversions, including Spatie fit modes and crop positions; image dimensions, fit modes, crop positions, and collection names are configuration, not hardcoded package behavior.

`SohrabAzinfar\Taxonomy\Services\TermMediaService` adds transaction, row-locking, featured-image, and deletion-cleanup helpers while preserving the existing media API:

```php
use SohrabAzinfar\Taxonomy\Services\TermMediaService;

$media = app(TermMediaService::class);

$image = $media->addImage($term, storage_path('app/public/cover.jpg'), 'Cover');
$attachment = $media->addAttachment($term, storage_path('app/public/spec.pdf'));

$media->setFeaturedImage($term, $image);
$featured = $media->featuredImage($term);
$images = $media->images($term);
```

See [docs/MEDIA.md](docs/MEDIA.md) for collections, disks, conversions, fit modes, crop positions, featured images, deletion behavior, morph maps, exceptions, and upgrade notes.

## Quick start

Configure a taxonomy:

```php
// config/taxonomy.php
return [
    'default_language' => 'en',
    'languages' => ['en'],
    'taxonomies' => [
        'category' => [
            'hierarchical' => true,
            'assignment' => 'multiple',
            'models' => [],
            'languages' => ['*'],
            'slug' => ['generate' => true],
            'unique' => ['name' => false, 'slug' => true],
            'deletion' => ['children' => 'restrict'],
        ],
    ],
    'cache' => ['enabled' => false, 'ttl' => 3600],
];
```

Create and query Terms:

```php
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;
use SohrabAzinfar\Taxonomy\Services\TermService;

$terms = app(TermService::class);

$news = $terms->create([
    'taxonomy' => 'category',
    'name' => 'News',
    'status' => 'published',
]);

$roots = Taxonomy::terms('category')
    ->whereLanguage('en')
    ->published()
    ->roots()
    ->get();
```

## Documentation

- [Installation](docs/INSTALLATION.md) — requirements, private install, configuration, migrations, cache.
- [Usage](docs/USAGE.md) — complete public API: configuration, Terms, languages, hierarchy, assignments, queries, metadata, lifecycle, deletion, events, bulk, cache, exceptions, limitations.
- [Media](docs/MEDIA.md) — Spatie Media Library integration, collections, conversions, fit modes, crop positions, featured images, deletion, upgrade notes.
- [Changelog](CHANGELOG.md) — release history, breaking changes, and upgrade notes.
- [Examples](docs/EXAMPLES.md) — practical Post and Product examples (illustrative).
- [Release readiness](docs/RELEASE.md) — release checklist and process.
- [Public API contract](docs/PUBLIC_API.md) — API expectations and implemented surface.
- [Database design](docs/DATABASE.md) — schema, indexes, portability, and CI verification.
- [Architecture](docs/ARCHITECTURE.md) — structural constraints.
- [Product specification](docs/SPECIFICATION.md) — approved requirements.
- [Decisions](docs/DECISIONS.md) — decision log.
- [Development status](docs/DEVELOPMENT_STATUS.md) — factual progress and verification.

## Development

- [`AI_GUIDE.md`](AI_GUIDE.md) — mandatory development workflow and change control.
- [`plans/ROADMAP.md`](plans/ROADMAP.md) — phase sequence and completion rules.

## Testing and quality

```bash
composer test          # Pest
composer format        # Laravel Pint
composer analyse       # PHPStan level 6
```

Test dependencies are installed from `composer.json`; the test harness publishes Spatie's migration for the isolated test database. CI runs the Pest suite, including media tests, on SQLite, MySQL 8.4, MariaDB 11.4, and PostgreSQL 16, and runs Pint, PHPStan, and Composer validation in the SQLite quality job.

## Limitations

- No tagged release and no Packagist publication yet.
- SEO, permissions, audit logging, import/export, routes, and UI are out of scope.
- No media upload endpoints, media deduplication, or per-Term size limits beyond Spatie configuration are provided.
- Real cross-process contention for single-mode assignment is not automated.
- Direct Eloquent writes bypass package rules, events, and cache invalidation.
- See [docs/USAGE.md](docs/USAGE.md#limitations) and [docs/MEDIA.md](docs/MEDIA.md#limitations) for the full lists.

## License

MIT. See [LICENSE](LICENSE).
