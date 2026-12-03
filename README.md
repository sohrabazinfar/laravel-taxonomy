# Laravel Taxonomy

A standalone Laravel package for configuration-defined Taxonomy Types and database-backed Terms, with hierarchies, languages, polymorphic assignments, metadata, lifecycle statuses, events, bulk operations, and optional caching.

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
- Eloquent-compatible query API with taxonomy, language, status, name, slug, parent, tree, ordering, pagination, and metadata filters.
- JSON-compatible metadata with set, get, remove, and filtering.
- Draft/published/archived statuses with publication and archive timestamps, plus soft deletes.
- Vetoable pre-operation events and after-commit post-operation events.
- Bulk create, update, delete, restore, publish, archive, attach, detach, and reorder, with optional atomic execution.
- Optional caching for hierarchy reads with per-taxonomy and global clearing.
- Optional, separate Spatie Media Library integration for per-Term images and attachments, with no Spatie dependency in core.
- Verified against SQLite, MySQL 8.4, MariaDB 11.4, and PostgreSQL 16.

## Requirements

- PHP 8.4 or newer.
- Laravel 13 or newer.
- MySQL, MariaDB, PostgreSQL, or SQLite.
- A Laravel cache store if caching is enabled.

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
php artisan migrate
```

See [docs/INSTALLATION.md](docs/INSTALLATION.md) for requirements, configuration publishing, migrations, and cache setup. See [docs/PRIVATE_DISTRIBUTION.md](docs/PRIVATE_DISTRIBUTION.md) for the authoritative private distribution guide: dual path repositories for both packages, CI and production layouts, authentication, and versioning caveats. A VCS install of the core package alone is documented there as an alternative.

## Optional media integration

Media support is a separate, optional package:
[`packages/laravel-taxonomy-spatie-media`](packages/laravel-taxonomy-spatie-media/README.md).
It integrates Spatie Media Library to attach images and attachments to Terms and
to mark one existing image as featured, without adding Spatie to the core
package. Core requirements, migrations, and `composer.json` are unchanged when
the integration is not installed.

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

- [Installation](docs/INSTALLATION.md) — requirements, VCS install, configuration, migrations, cache.
- [Usage](docs/USAGE.md) — complete public API: configuration, Terms, languages, hierarchy, assignments, queries, metadata, lifecycle, deletion, events, bulk, cache, exceptions, limitations.
- [Examples](docs/EXAMPLES.md) — practical Post and Product examples (illustrative).
- [Release readiness](docs/RELEASE.md) — release checklist and process.
- [Public API contract](docs/PUBLIC_API.md) — API expectations and implemented surface.
- [Database design](docs/DATABASE.md) — schema, indexes, portability, and CI verification.
- [Architecture](docs/ARCHITECTURE.md) — structural constraints.
- [Product specification](docs/SPECIFICATION.md) — approved requirements.
- [Decisions](docs/DECISIONS.md) — decision log.
- [Development status](docs/DEVELOPMENT_STATUS.md) — factual progress and verification.
- [Media integration](packages/laravel-taxonomy-spatie-media/README.md) — optional Spatie Media Library package.

## Development

- [`AI_GUIDE.md`](AI_GUIDE.md) — mandatory development workflow and change control.
- [`plans/ROADMAP.md`](plans/ROADMAP.md) — phase sequence and completion rules.

## Testing and quality

```bash
composer test          # Pest
composer format        # Laravel Pint
composer analyse       # PHPStan level 6
```

CI runs the Pest suite on SQLite, MySQL 8.4, MariaDB 11.4, and PostgreSQL 16, and runs Pint, PHPStan, and Composer validation in the SQLite quality job. An isolated `media` job runs the optional integration package's tests and quality checks on SQLite with the required image extensions, and a `media-database` matrix runs the integration suite on the three server engines so its row-locking tests execute.

## Limitations

- No tagged release and no Packagist publication yet.
- Core has no media features; use the optional [media integration](packages/laravel-taxonomy-spatie-media/README.md). SEO, permissions, audit logging, import/export, routes, and UI are out of scope.
- Real cross-process contention for single-mode assignment is not automated.
- Direct Eloquent writes bypass package rules, events, and cache invalidation.
- See [docs/USAGE.md](docs/USAGE.md#limitations) for the full list.

## License

MIT. See [LICENSE](LICENSE).
