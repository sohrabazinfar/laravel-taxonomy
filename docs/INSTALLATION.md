# Installation

This guide installs `sohrabazinfar/laravel-taxonomy` in a Laravel application.

## Requirements

- PHP 8.4 or newer.
- Laravel 13 or newer (`illuminate/contracts`, `illuminate/database`, `illuminate/support`, and `illuminate/validation` version `^13.0`).
- One of the supported databases: MySQL, MariaDB, PostgreSQL, or SQLite.
- A Laravel cache store if you enable caching (see [Cache requirements](#cache-requirements)).

The package has no dependency on any CMS, admin panel, or media library.

## Install from the private repository

The package is not published on Packagist and has no tagged release. The repository is private, so install it from a local checkout with a Composer path repository. This is the recommended method and the only one that also supports the optional [media integration](../packages/laravel-taxonomy-spatie-media/docs/INSTALLATION.md). The complete guide, including CI and production layouts, is [PRIVATE_DISTRIBUTION.md](PRIVATE_DISTRIBUTION.md).

Clone the repository once:

```bash
git clone git@github.com:sohrabazinfar/laravel-taxonomy.git ../laravel-taxonomy
```

Add a path repository to the `repositories` array of your application's `composer.json` and require the package with a stable constraint:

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
```

The `versions` override labels the checkout as `1.0.0`; it does not create a release. The installed code is whatever the checkout contains. Set `"symlink": false` for CI and production. See [PRIVATE_DISTRIBUTION.md](PRIVATE_DISTRIBUTION.md) for refresh behavior, CI checkout, and production builds.

### Alternative: VCS for the core package only

The core package can also be installed directly from its Git repository. This route works for core alone; it does not install the media package, which lives in a subdirectory and is not visible through the monorepo's VCS root.

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/sohrabazinfar/laravel-taxonomy.git"
        }
    ],
    "require": {
        "sohrabazinfar/laravel-taxonomy": "dev-main#<commit-sha>"
    }
}
```

The `#<commit-sha>` fragment pins the exact commit; omit it to follow the tip of `main`. The private repository requires authentication, covered in [PRIVATE_DISTRIBUTION.md](PRIVATE_DISTRIBUTION.md#authentication). When a tagged release is published later, replace the dev constraint with the released version constraint.

The package registers `SohrabAzinfar\Taxonomy\TaxonomyServiceProvider` through Composer package discovery, so no manual provider registration is required.

## Publish the configuration

Publish the default configuration file:

```bash
php artisan vendor:publish --tag=taxonomy-config
```

This creates `config/taxonomy.php` in your application. The package also merges its own defaults, so the file only needs the values you want to change.

Configuration is validated during application boot. Invalid keys, unknown options, duplicate language codes, a default language that is not configured, or an unsupported assignment/deletion value raise `SohrabAzinfar\Taxonomy\Exceptions\InvalidConfigurationException`.

See [USAGE.md](USAGE.md#configuration) for every configuration key and its default.

## Run the migrations

The package migrations are loaded automatically by the service provider. Run your normal migration command:

```bash
php artisan migrate
```

The migrations create:

- `terms`: the package-owned Term table.
- `termables`: the polymorphic pivot table used for model assignments.
- The uniqueness key columns and unique indexes on `terms`.

No migration publishing step exists; the package migrations are executed directly from the package. Rolling them back removes the package tables.

## Cache requirements

Caching is optional and disabled by default. When you enable it:

```php
'cache' => [
    'enabled' => true,
    'ttl' => 3600,
],
```

- The package uses your application's **default cache store**.
- Every standard Laravel cache store works; Redis is not required.
- Use a **shared** store (for example Redis or a database cache) when the application runs on more than one server. The default `file` store is per-server, so other servers would keep serving stale entries.
- `ttl` is a non-negative integer in seconds. A value of `0` bypasses the cache.
- The database remains the source of truth.

If you change the cache store or disable caching at runtime, call `Taxonomy::clearCache()` to discard entries created while caching was enabled.

## Verify the installation

A minimal check that the package is wired up:

```php
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;

$terms = Taxonomy::terms('category')->get();
```

With the shipped configuration, `category` exists, so this query runs without a `TaxonomyNotFoundException`. Configure at least one taxonomy and language before creating Terms.

## Upgrading and uninstalling

- Uninstalling the package does not delete your data automatically. Drop the `terms` and `termables` tables manually if you no longer need them.
- Changing the configuration never deletes or mutates existing Terms.
- Removing a taxonomy from configuration makes its stored Terms unreachable through the package APIs; it does not remove their rows.
