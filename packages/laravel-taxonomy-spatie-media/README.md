# Laravel Taxonomy — Spatie Media Library Integration

Optional integration that attaches images and attachments to core Terms with
[Spatie Laravel Media Library](https://github.com/spatie/laravel-medialibrary),
without adding Spatie to the core `sohrabazinfar/laravel-taxonomy` package.

- Composer: `sohrabazinfar/laravel-taxonomy-spatie-media`
- Namespace: `SohrabAzinfar\TaxonomyMedia`
- PHP: 8.4+
- Laravel: 13+
- Core package: `sohrabazinfar/laravel-taxonomy` (required)
- Spatie Media Library: `^11.23`
- License: MIT

## What it provides

- Two Spatie collections per Term: `images` and `attachments`.
- A featured-image marker stored on an existing `images` item, so featuring an
  image never duplicates the media row or the stored file.
- Configurable disk and MIME allowlists per collection.
- Compensation for failed additions so a failed call does not leave an orphan
  media row and never removes media added by another request.
- Media cleanup when a Term is force deleted through the core
  `TermDeletionService`. Cleanup sweeps media whose Term no longer exists, so
  cascade, promote, and concurrent subtree changes stay consistent.
- No Spatie dependency, trait, column, or migration in the core package.

## Requirements

- PHP 8.4 or newer with `ext-exif`, `ext-fileinfo`, `ext-json`, `ext-mbstring`,
  and `ext-zlib` (required by Spatie Media Library and `spatie/image`).
- Laravel 13 or newer.
- `sohrabazinfar/laravel-taxonomy` installed and migrated.
- `spatie/laravel-medialibrary` `^11.23` installed and its migration published
  and run.

`ext-gd` or `ext-imagick` is only needed if your application adds its own image
conversions. This integration registers no conversions.

## Installation

See [docs/INSTALLATION.md](docs/INSTALLATION.md) for the full steps. In short,
install both packages from a single checkout of the monorepo with two Composer
path repositories (neither package is published on Packagist and there is no
tag):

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

Then:

```bash
composer update
php artisan vendor:publish --provider="Spatie\MediaLibrary\MediaLibraryServiceProvider" --tag="medialibrary-migrations"
php artisan vendor:publish --tag=taxonomy-media-config
php artisan migrate
```

A VCS repository pointed at the monorepo root exposes the core package only, not
this subdirectory. The authoritative guide for private installation, including
CI and production layouts, is
[PRIVATE_DISTRIBUTION.md](../../docs/PRIVATE_DISTRIBUTION.md).

## Quick start

```php
use SohrabAzinfar\TaxonomyMedia\Services\TermMediaService;

$media = app(TermMediaService::class);

$image = $media->addImage($term, storage_path('app/public/cover.jpg'), 'Cover');
$attachment = $media->addAttachment($term, storage_path('app/public/spec.pdf'));

$media->setFeaturedImage($term, $image);

$featured = $media->featuredImage($term);
$images = $media->images($term);
$attachments = $media->attachments($term);
```

The service is the supported entry point. Core `Term` does not implement
Spatie's `HasMedia`; media is stored against the adapter model
`SohrabAzinfar\TaxonomyMedia\Models\TermMediaOwner`, which uses the `terms`
table and the Term primary key.

## Behavior and guarantees

- **Collections:** `images` and `attachments`; MIME types are enforced by
  Spatie and configurable in `config/taxonomy-media.php`. The default image
  allowlist excludes SVG because unsanitized SVGs can carry active content.
- **Featured image:** a boolean `featured` custom property on one existing
  `images` row. At most one image per Term is featured. Featuring does not add
  a media row or a file.
- **Failed additions:** if a media row is created but the operation fails, the
  service deletes only that attempt's row. It never deletes media added
  concurrently, and it preserves the original exception if compensation fails.
- **Soft deletes:** media is retained and is available again after restore.
  Adds and featured-image changes are rejected while the Term is trashed.
- **Force deletes:** after the core `TermDeletionService` force deletes a Term,
  the service purges media whose Term no longer exists. A `cascade` subtree that
  is deleted is swept; `promote` keeps the reparented children and their media;
  `restrict` rejects the deletion without removing media. A child created
  concurrently after the subtree is computed still exists, so its media is
  retained.
- **Cleanup failure:** files are removed per media row while the purge
  transaction is open, so a failure part way through can restore media rows
  while leaving earlier files removed. Failures are logged with the number of
  items already deleted.
- **Outer transactions:** cleanup runs from `TermDeleted`, before an enclosing
  transaction commits. If you wrap `TermDeletionService::forceDelete()` in your
  own transaction and it later rolls back, media rows can return but files are
  already gone. Do not wrap the deletion service in an outer transaction.
- **Direct Eloquent deletes:** `$term->forceDelete()` does not fire the package
  cleanup event, so its media is swept by the next service force delete or by
  an explicit purge call. Use `TermDeletionService`.
- **Concurrency:** featured changes and additions run in a transaction and lock
  the Term row with `lockForUpdate()` on server databases. SQLite ignores row
  locks.
- **Morph map:** media rows use the adapter FQCN by default. An optional
  `morph_alias` stores a short type; if the alias is not registered, the
  adapter falls back to its FQCN, so `enforceMorphMap()` does not break media
  operations. An alias already mapped to another class is not overwritten.
  Previous aliases listed in `legacy_morph_aliases` remain readable,
  deletable, and purgeable.
- **Read-only adapter:** `TermMediaOwner` refuses `save()`, `update()`,
  `delete()`, and `forceDelete()`, including query-builder `delete()`,
  `update()`, and `insert()` calls; use the core services for Term changes.
  `delete()`/`forceDelete()` throw before Spatie's `deleting` listener can
  remove media, so a rejected delete preserves the Term's media.

## Documentation

- [Installation](docs/INSTALLATION.md)
- [Usage](docs/USAGE.md)

## Testing and quality

```bash
cd packages/laravel-taxonomy-spatie-media
composer install
vendor/bin/pest
vendor/bin/pint --test
vendor/bin/phpstan analyse --no-progress --memory-limit=1G
```

The integration test suite honors `DB_CONNECTION`. It runs on SQLite by default;
set `DB_CONNECTION` plus `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and
`DB_PASSWORD` to run it against MySQL, MariaDB, or PostgreSQL. The `FOR UPDATE`
assertions are skipped on SQLite because its grammar does not emit the clause;
the CI `media-database` jobs are configured to run them against all three server
engines.

If your local PHP lacks `ext-exif`, use
`composer install --ignore-platform-req=ext-exif` for development only.
Production and CI must provide the extension.

## Limitations

- Not published on Packagist and no tagged release; no standalone repository is
  created in this phase.
- No image conversions or responsive images are registered.
- Exactly-one-featured is enforced by the service, not by a database
  constraint. Concurrent featured changes are serialized by the Term row lock
  on server databases only, and an outer `REPEATABLE READ` transaction can
  weaken that guarantee.
- Media is attached to a read-only adapter model, not directly to `Term`.
  Query media through `TermMediaService` rather than assuming `$term->media()`
  exists.

## License

MIT. See [LICENSE](LICENSE).
