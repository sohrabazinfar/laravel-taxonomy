# Installation

This guide installs `sohrabazinfar/laravel-taxonomy-spatie-media` alongside
`sohrabazinfar/laravel-taxonomy`.

The integration is shipped inside the core repository at
`packages/laravel-taxonomy-spatie-media`. It is not published on Packagist and
has no tagged release. A standalone Composer VCS install would require the
integration to be split into its own repository, which has not been done. A VCS
repository pointed at the monorepo root exposes the core package only, not this
subdirectory. Install the integration today with two Composer path
repositories, one for each package, against a single checkout.

## Requirements

- PHP 8.4 or newer.
- Laravel 13 or newer.
- The core package `sohrabazinfar/laravel-taxonomy` installed and migrated.
- Spatie Media Library `^11.23` (installed as a dependency of this package).
- PHP extensions: `ext-exif`, `ext-fileinfo`, `ext-json`, `ext-mbstring`, and
  `ext-zlib`. `ext-gd` or `ext-imagick` is only needed if your application adds
  its own image conversions.

Spatie Media Library requires `ext-exif`. Install it in production and CI; do
not install with `--ignore-platform-req=ext-exif` for a real deployment.

## 1. Install both packages from one checkout

The integration and the core package are installed together from a single checkout of the monorepo with two Composer path repositories. This is the recommended method; the full guide, including CI and production layouts, is [PRIVATE_DISTRIBUTION.md](../../../docs/PRIVATE_DISTRIBUTION.md).

Clone the repository once:

```bash
git clone git@github.com:sohrabazinfar/laravel-taxonomy.git ../laravel-taxonomy
```

Add both path repositories to your application's `composer.json` (adjust the paths to your checkout):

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
        },
        {
            "type": "path",
            "url": "../laravel-taxonomy/packages/laravel-taxonomy-spatie-media",
            "options": {
                "symlink": true,
                "versions": {
                    "sohrabazinfar/laravel-taxonomy-spatie-media": "1.0.0"
                }
            }
        }
    ],
    "require": {
        "sohrabazinfar/laravel-taxonomy": "^1.0",
        "sohrabazinfar/laravel-taxonomy-spatie-media": "^1.0"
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

The `versions` overrides present each path package as `1.0.0`. They are synthetic labels, not releases: the installed code is whatever the checkout contains. The core override also satisfies the integration's `^1.0@dev || dev-main` core constraint. Without overrides, Composer infers `dev-main` from the checkout and the application must request `dev-main` with `@dev` stability instead.

Set `"symlink": false` for CI and production so installed files are copies. The integration's own `composer.json` contains a path repository to `../..` for its local development and tests. Composer ignores a dependency's `repositories` section, so your application must declare the core path repository itself, as above.

To refresh installed content after changing branches or pulling commits, run `composer reinstall sohrabazinfar/laravel-taxonomy sohrabazinfar/laravel-taxonomy-spatie-media`. A plain `composer update` does not re-copy path package content.

A VCS repository pointed at the monorepo root resolves the core package only; it does not expose this integration. Install the integration with the path repositories above.

The package registers `SohrabAzinfar\TaxonomyMedia\TaxonomyMediaServiceProvider`
through Composer package discovery. No manual provider registration is needed.

## 2. Publish and run the Spatie migration

Spatie Media Library does **not** run its migration automatically. Publish it
and migrate:

```bash
php artisan vendor:publish --provider="Spatie\MediaLibrary\MediaLibraryServiceProvider" --tag="medialibrary-migrations"
php artisan migrate
```

If you already use Spatie Media Library, skip this step when the `media` table
already exists.

## 3. Publish the integration configuration (optional)

```bash
php artisan vendor:publish --tag=taxonomy-media-config
```

This creates `config/taxonomy-media.php`. The package also merges its defaults,
so publish only when you need to change the disk or MIME allowlists.

```php
return [
    'collections' => [
        'images' => [
            'disk' => null,
            'mime_types' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/avif'],
        ],
        'attachments' => [
            'disk' => null,
            'mime_types' => [
                'application/pdf',
                'text/plain',
                'text/csv',
                'application/zip',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-excel',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ],
        ],
    ],
    'cleanup' => [
        'log_channel' => null,
    ],
    'morph_alias' => null,
];
```

- `disk = null` uses `media-library.disk_name`. Set a disk name to override it
  per collection.
- `mime_types` is an allowlist enforced by Spatie. An empty list allows any
  MIME type. The default image allowlist excludes `image/svg+xml`; add it only
  if your application sanitizes SVGs and serves them safely.
- `cleanup.log_channel = null` uses the application's default log channel.
- `morph_alias = null` stores the adapter FQCN in `model_type`. Set a short
  alias if your application uses a morph map; see
  [Usage](USAGE.md#morph-maps).

The configured disk must exist in `config/filesystems.php`. When serving media
from the local `public` disk, run `php artisan storage:link`.

## Verify the installation

Create a Term and attach a file:

```php
use SohrabAzinfar\TaxonomyMedia\Services\TermMediaService;

$term = app(\SohrabAzinfar\Taxonomy\Services\TermService::class)->create([
    'taxonomy' => 'category',
    'name' => 'News',
]);

$image = app(TermMediaService::class)->addImage(
    $term,
    storage_path('app/public/example.png'),
);

$image->getUrl();
```

## Upgrading and uninstalling

- Removing this package does not delete Terms or media rows. Delete the `media`
  table and its files manually if you no longer need them.
- Media rows store the adapter FQCN in `model_type` by default, or the
  configured `morph_alias`, and the Term primary key in `model_id`. Keep this in
  mind if you migrate or purge media outside the package. If you change the
  alias, list old values in `taxonomy-media.legacy_morph_aliases` so purge
  operations still find those rows.
- `TermMediaOwner` is a read-only adapter. Mutating or deleting it, including
  through query-builder `delete()`/`update()`/`insert()`, throws
  `LogicException`; use the core taxonomy services for Term changes. A rejected
  delete leaves the Term's media untouched.
- Uninstalling the integration does not change core tables, configuration, or
  dependencies.
