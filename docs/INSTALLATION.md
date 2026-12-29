# Installation

This guide installs `sohrabazinfar/laravel-taxonomy` in a Laravel application. The package provides taxonomy management and Spatie Media Library integration together.

## Requirements

- PHP 8.4 or newer.
- Laravel 13 or newer (`illuminate/contracts`, `illuminate/database`, `illuminate/support`, and `illuminate/validation` version `^13.0`).
- One of the supported databases: MySQL, MariaDB, PostgreSQL, or SQLite.
- A Laravel cache store if you enable caching (see [Cache requirements](#cache-requirements)).
- PHP extensions `ext-exif`, `ext-fileinfo`, `ext-json`, `ext-mbstring`, and `ext-zlib`, required by `spatie/laravel-medialibrary`. `ext-gd` or `ext-imagick` is needed when image conversions are configured.

`spatie/laravel-medialibrary` `^11.0` is installed automatically as a Composer dependency. Do not install with `--ignore-platform-req=ext-exif` for a real deployment; production and CI must provide the extension.

## Install from the private repository

The package is not published on Packagist and has no tagged release. The repository is private, so install it from a local checkout with a Composer path repository. The complete guide, including CI and production layouts, is [PRIVATE_DISTRIBUTION.md](PRIVATE_DISTRIBUTION.md).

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

### Alternative: VCS installation

The package can also be installed directly from its Git repository:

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

The package registers `SohrabAzinfar\Taxonomy\TaxonomyServiceProvider` through Composer package discovery, so no manual provider registration is required. Spatie Media Library registers its own service provider through its own package discovery.

## Publish the configuration

Publish the default configuration files:

```bash
php artisan vendor:publish --tag=taxonomy-config
php artisan vendor:publish --tag=taxonomy-media-config
```

`taxonomy-config` creates `config/taxonomy.php`. `taxonomy-media-config` creates `config/taxonomy-media.php` for collections, storage disks, MIME allowlists, conversions (including fit modes and crop positions), featured media, and media cleanup. The package also merges its own defaults, so the files only need the values you want to change.

Taxonomy configuration is validated during application boot. Invalid keys, unknown options, duplicate language codes, a default language that is not configured, or an unsupported assignment/deletion value raise `SohrabAzinfar\Taxonomy\Exceptions\InvalidConfigurationException`.

See [USAGE.md](USAGE.md#configuration) for taxonomy configuration and [MEDIA.md](MEDIA.md#configuration) for media configuration.

## Run the migrations

The package migrations are loaded automatically by the service provider. Spatie Media Library does **not** run its migration automatically, and this package does not duplicate or publish it for you. Publish Spatie's migration explicitly and then migrate:

```bash
php artisan vendor:publish --provider="Spatie\MediaLibrary\MediaLibraryServiceProvider" --tag="medialibrary-migrations"
php artisan migrate
```

This creates:

- `terms`: the package-owned Term table.
- `termables`: the polymorphic pivot table used for model assignments.
- The uniqueness key columns and unique indexes on `terms`.
- `media`: Spatie Media Library's table, from the published Spatie migration.

If your application already uses Spatie Media Library and has a `media` table, skip publishing Spatie's migration and just run `php artisan migrate`.

The taxonomy migrations are executed directly from the package; rolling them back removes the package tables. When serving media from the local `public` disk, run `php artisan storage:link`.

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
use SohrabAzinfar\Taxonomy\Models\Term;
use SohrabAzinfar\Taxonomy\Services\TermMediaService;
use SohrabAzinfar\Taxonomy\Services\TermService;

$terms = Taxonomy::terms('category')->get();

$term = app(TermService::class)->create([
    'taxonomy' => 'category',
    'name' => 'News',
]);

$image = app(TermMediaService::class)->addImage(
    $term,
    storage_path('app/public/example.png'),
);

$image->getUrl();
```

With the shipped configuration, `category` exists, so the taxonomy query runs without a `TaxonomyNotFoundException`. Configure at least one taxonomy and language before creating Terms. `Term` implements `Spatie\MediaLibrary\HasMedia`, so native Spatie calls also work.

## Upgrading and uninstalling

- Uninstalling the package does not delete your data automatically. Drop the `terms`, `termables`, and `media` tables manually if you no longer need them, and remove stored media files.
- Changing the configuration never deletes or mutates existing Terms.
- Removing a taxonomy from configuration makes its stored Terms unreachable through the package APIs; it does not remove their rows.
- Upgrading from the removed companion media package is covered in [MEDIA.md](MEDIA.md#upgrading-from-the-old-companion-package).
