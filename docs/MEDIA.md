# Media Management

The core `sohrabazinfar/laravel-taxonomy` package includes native
[Spatie Laravel Media Library](https://github.com/spatie/laravel-medialibrary)
integration. `spatie/laravel-medialibrary` `^11.0` is a required Composer
dependency, the core `Term` model implements Spatie's `HasMedia` contract, and
media support is available without a separate package.

## Requirements

- PHP 8.4 or newer.
- Laravel 13 or newer.
- `spatie/laravel-medialibrary` `^11.0` (installed automatically by Composer).
- PHP extensions `ext-exif`, `ext-fileinfo`, `ext-json`, `ext-mbstring`, and
  `ext-zlib`. `ext-gd` or `ext-imagick` is needed when image conversions are
  configured.

Spatie Media Library requires `ext-exif`. Install it in production and CI; do
not install with `--ignore-platform-req=ext-exif` for a real deployment.

## Installation

The package depends on Spatie Media Library, so `composer require` installs it
automatically. Spatie does not run its database migration automatically and
the taxonomy package does not publish or duplicate it. Publish and run Spatie's
migration explicitly:

```bash
php artisan vendor:publish --provider="Spatie\MediaLibrary\MediaLibraryServiceProvider" --tag="medialibrary-migrations"
php artisan migrate
```

If your application already uses Spatie Media Library and has a `media` table,
skip that step.

Publish the package configuration (optional; defaults are merged automatically):

```bash
php artisan vendor:publish --tag=taxonomy-config
php artisan vendor:publish --tag=taxonomy-media-config
```

When serving media from the local `public` disk, run:

```bash
php artisan storage:link
```

Spatie's service provider and `TaxonomyServiceProvider` are both registered
through standard Laravel package discovery. No manual provider registration is
required.

## Configuration

Media configuration lives in `config/taxonomy-media.php`:

```php
return [
    'collections' => [
        'images' => [
            'disk' => null,
            'conversions_disk' => null,
            'mime_types' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/avif'],
            'responsive_images' => false,
            'conversions' => [
                // 'thumb' => [
                //     'width' => 300,
                //     'height' => 300,
                //     'fit' => 'crop',
                //     'crop_position' => 'center',
                //     'format' => 'webp',
                //     'quality' => 80,
                //     'non_queued' => false,
                //     'keep_original_format' => false,
                //     'responsive_images' => false,
                // ],
            ],
        ],
        'attachments' => [
            'disk' => null,
            'conversions_disk' => null,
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
            'responsive_images' => false,
            'conversions' => [],
        ],
    ],
    'morph_alias' => null,
    'legacy_morph_aliases' => [],
    'cleanup' => [
        'log_channel' => null,
    ],
];
```

| Key | Type | Default | Meaning |
|---|---|---|---|
| `collections` | `array<string, array>` | `images`, `attachments` | Every key registers a Spatie collection on `Term`. |
| `collections.*.disk` | `?string` | `null` | `null` uses `media-library.disk_name`; otherwise a configured filesystem disk. |
| `collections.*.conversions_disk` | `?string` | `null` | `null` stores conversions with the original media. |
| `collections.*.mime_types` | `list<string>` | see above | Allowlist enforced by Spatie; an empty list allows any MIME type. |
| `collections.*.responsive_images` | `bool` | `false` | Generate responsive images for the collection. |
| `collections.*.conversions` | `array<string, array>` | `[]` | Named conversions; supports `width`, `height`, `fit`, `crop_position`, `format`, `quality`, `non_queued`, `keep_original_format`, and `responsive_images`. |
| `collections.*.conversions.*.fit` | `?string` | `null` | Optional Spatie fit mode: `contain`, `max`, `fill`, `fill-max`, `stretch`, or `crop`. Requires positive `width` and `height`. |
| `collections.*.conversions.*.crop_position` | `?string` | `null` | Optional crop position for `fit: crop`: `topLeft`, `top`, `topRight`, `left`, `center`, `right`, `bottomLeft`, `bottom`, `bottomRight`. |
| `morph_alias` | `?string` | `null` | Optional short morph type stored in `media.model_type`. |
| `legacy_morph_aliases` | `list<string>` | `[]` | Previous morph types kept readable, deletable, and purgeable. |
| `cleanup.log_channel` | `?string` | `null` | Log channel for post-commit cleanup failures. |

Collection names, conversion dimensions, fit modes, and crop positions are
configuration values, not hardcoded package behavior. Add or rename collections
in the `collections` map and configure conversions there. The `images` and
`attachments` keys back the `addImage()` and `addAttachment()` helpers; use
`addMedia()` or the native Spatie API for additional collections.

### Fit modes and crop positions

The optional `fit` option maps directly to Spatie Image's `fit()` method. It
requires positive integer `width` and `height` values.

```php
'conversions' => [
    'card' => [
        'width' => 640,
        'height' => 360,
        'fit' => 'crop',
        'crop_position' => 'top',
        'quality' => 90,
    ],
],
```

| `fit` | Output behavior |
|---|---|
| `contain` | Scales to fit inside the target box while preserving aspect ratio; may upscale. |
| `max` | Scales down to fit inside the target box while preserving aspect ratio; never upscales. |
| `fill` | Fits inside the target box without upscaling, then pads to the exact target dimensions. |
| `fill-max` | Scales (including upscaling) to fill the target box, then pads to the exact target dimensions. |
| `stretch` | Forces exact target dimensions, ignoring aspect ratio. |
| `crop` | Produces exact target dimensions and crops overflow, centered by default. |

`crop_position` is optional and only valid when `fit` is `crop`. It uses
Spatie's `Spatie\Image\Enums\CropPosition` values:

`topLeft`, `top`, `topRight`, `left`, `center`, `right`, `bottomLeft`,
`bottom`, `bottomRight`.

The default is `center`. Non-center positions use Spatie's native
`focalCropAndResize()` with the crop position's offset percentages.

When `fit` is omitted, the conversion keeps the previous behavior: Spatie's
`width()` and `height()` manipulations are applied without cropping. Omit
`fit` to preserve existing configurations; cropping is never enabled implicitly.

Media configuration is validated during application boot and before adding
Term media. Unknown keys, unsupported `fit` modes or crop positions, missing
dimensions for `fit`, and invalid option types raise
`SohrabAzinfar\Taxonomy\Exceptions\InvalidConfigurationException`.

The default image allowlist deliberately excludes `image/svg+xml`. SVG can
carry active content, and serving an unsanitized upload inline can enable
stored XSS. Add it only if your application sanitizes SVGs and serves them with
a restrictive `Content-Security-Policy` and `Content-Disposition`.

The configured disk must exist in `config/filesystems.php`.

## Native Term media API

`SohrabAzinfar\Taxonomy\Models\Term` implements
`Spatie\MediaLibrary\HasMedia` and uses `InteractsWithMedia`. Standard Spatie
methods work directly:

```php
use SohrabAzinfar\Taxonomy\Models\Term;

/** @var Term $term */
$media = $term->addMedia(storage_path('app/public/cover.jpg'))
    ->usingName('Cover')
    ->toMediaCollection('images');

$images = $term->getMedia('images');
$url = $term->getFirstMediaUrl('images');
$path = $term->getFirstMediaPath('images');
```

Media rows store `model_type = Term::class` by default (or `morph_alias` when
configured) and `model_id = <Term primary key>`. Spatie's converters,
collections, responsive images, and media model features work as documented by
Spatie.

## Service API

`SohrabAzinfar\Taxonomy\Services\TermMediaService` remains available for the
higher-level helpers with transaction and locking guarantees. Resolve it from
the container:

```php
use SohrabAzinfar\Taxonomy\Services\TermMediaService;

$media = app(TermMediaService::class);
```

| Method | Returns |
|---|---|
| `addImage(Term $term, string $path, ?string $name = null, ?string $fileName = null)` | `Media` |
| `addAttachment(Term $term, string $path, ?string $name = null, ?string $fileName = null)` | `Media` |
| `addMedia(Term $term, string $path, string $collection, ?string $name = null, ?string $fileName = null)` | `Media` |
| `images(Term $term)` | `MediaCollection<int, Media>` |
| `attachments(Term $term)` | `MediaCollection<int, Media>` |
| `media(Term $term, string $collection)` | `MediaCollection<int, Media>` |
| `featuredImage(Term $term)` | `?Media` |
| `setFeaturedImage(Term $term, Media\|int\|string $media)` | `Media` |
| `clearFeaturedImage(Term $term)` | `void` |
| `deleteMedia(Term $term, Media\|int\|string $media)` | `void` |
| `purgeForTerms(array $termIds)` | `int` |
| `purgeOrphanedMedia()` | `int` |

Constants are available in
`SohrabAzinfar\Taxonomy\Support\MediaCollections`:

```php
MediaCollections::IMAGES;            // 'images'
MediaCollections::ATTACHMENTS;       // 'attachments'
MediaCollections::FEATURED_PROPERTY; // 'featured'
```

### Adding media

```php
$image = $media->addImage($term, storage_path('app/public/cover.jpg'));
$image = $media->addImage(
    $term,
    storage_path('app/public/cover.jpg'),
    name: 'Cover',
    fileName: 'cover.jpg',
);

$attachment = $media->addAttachment($term, storage_path('app/public/spec.pdf'));

$custom = $media->addMedia($term, storage_path('app/public/banner.png'), 'banners');
```

- `$path` must be an existing readable file. A missing or unreadable file raises
  `MediaOperationFailedException::fileMissing()`.
- The caller's source file is preserved (`preservingOriginal()`).
- `$name` sets the media display name; `$fileName` sets the stored file name.
- The collection must be configured in `taxonomy-media.collections`.
- The MIME type is checked against the collection allowlist. A rejected file
  raises `MediaOperationFailedException::couldNotAdd()`, wrapping Spatie's
  exception.
- The add runs in a transaction and locks the Term row on server databases.
- If the add fails after creating a media row, only that attempt's row is
  removed; concurrent media is untouched. Compensation failures are logged and
  the original add exception is preserved.
- Adding media to a soft-deleted Term raises `TermNotFoundException`.

### Listing media

```php
foreach ($media->images($term) as $image) {
    echo $image->getUrl();
}

$attachmentCount = $media->attachments($term)->count();
$customCount = $media->media($term, 'banners')->count();
```

These helpers return Spatie's `MediaCollection`. They also support the
`morph_alias` and `legacy_morph_aliases` configuration for reads and purges.
The native `Term::getMedia()` method reads rows for the current morph type.

### Featured image

A featured image is a logical marker stored in
`custom_properties['featured']` on one existing `images` row. Featuring does
not add a media row or a file.

```php
$image = $media->addImage($term, storage_path('app/public/cover.jpg'));

$featured = $media->setFeaturedImage($term, $image);
$featured = $media->featuredImage($term); // ?Media

$media->clearFeaturedImage($term);
```

`setFeaturedImage()`:

- runs in a database transaction and locks the Term row with `lockForUpdate()`
  on server databases; the Term must not be soft deleted;
- accepts a `Media` instance or media identifier;
- requires the target to be an `images` item belonging to the given Term,
  otherwise `InvalidFeaturedMediaException` is raised;
- clears the marker on other images of that Term, so at most one is featured;
- returns the refreshed target media.

`clearFeaturedImage()` clears the marker on every image of the Term and also
requires a non-trashed Term.

The one-featured rule is enforced by the service, not a database constraint.
Concurrent changes are serialized by the Term row lock when each call runs in
its own default transaction. An outer `REPEATABLE READ` transaction can weaken
that guarantee, and PostgreSQL may raise a serialization failure that the
caller should retry. SQLite ignores row locks.

### Deleting media

```php
$media->deleteMedia($term, $image);
```

The item must belong to the given Term; otherwise
`MediaOperationFailedException::mediaNotFound()` is raised. Spatie removes the
stored files when the media row is deleted. The Term may be soft deleted; a
Term that no longer exists raises `TermNotFoundException`.

## Term deletion behavior

- **Soft delete:** media rows and files are retained and available again after
  `restore()`. Write helpers that require a live Term (`addImage`,
  `addAttachment`, `addMedia`, `setFeaturedImage`, `clearFeaturedImage`) reject
  a trashed Term.
- **Force delete through `TermDeletionService`:** native Spatie deletion removes
  media and files for the deleted Term; a `TermDeleted` listener sweeps any
  remaining media whose Term no longer exists after the delete commits. Cascade
  force deletes sweep every deleted descendant. `promote` keeps reparented
  children and their media; `restrict` rejects the deletion and removes nothing.
- **Direct Eloquent force delete:** `$term->forceDelete()` triggers Spatie's
  native force-delete cleanup and removes the Term's media rows and files.
- **Direct database delete:** deletes that bypass Eloquent do not run model
  events; orphaned media is swept by the next service force delete or an
  explicit `purgeForTerms()` / `purgeOrphanedMedia()` call.

`purgeForTerms(array $termIds)` permanently deletes media for the given Term
identifiers inside a transaction without verifying the Term still exists.
`purgeOrphanedMedia()` deletes media whose Term row no longer exists.

Cleanup failures after a committed Term deletion are logged to
`taxonomy-media.cleanup.log_channel` (or the application default) and are not
thrown. Do not wrap `TermDeletionService::forceDelete()` in an outer
transaction: cleanup runs before an outer transaction commits, so a rollback can
restore media rows after their files have already been removed. A purge that
fails part way through cannot restore files removed for earlier rows.

## Morph maps

By default media rows store `Term::class`. To store a short type, set
`taxonomy-media.morph_alias` and either let the provider register the alias or
include it in your application morph map:

```php
use Illuminate\Database\Eloquent\Relations\Relation;
use SohrabAzinfar\Taxonomy\Models\Term;

Relation::morphMap(['term-media' => Term::class]);
```

```php
// config/taxonomy-media.php
'morph_alias' => 'term-media',
```

When using `Relation::enforceMorphMap()`, include the configured alias mapping
because Laravel and Spatie resolve every morph type through the enforced map. An
alias already mapped to a different class is left untouched and a warning is
logged. Changing the alias after media exists does not rewrite existing
`model_type` values; list old values in `legacy_morph_aliases` so reads and
purges still see those rows.

## Exceptions

- `SohrabAzinfar\Taxonomy\Exceptions\MediaOperationFailedException` extends
  `RuntimeException`: `fileMissing($path)`, `couldNotAdd($path, $collection,
  $previous)`, `mediaNotFound($identifier, $termId)`.
- `SohrabAzinfar\Taxonomy\Exceptions\InvalidFeaturedMediaException` extends
  `InvalidArgumentException`: raised when the target is not an image of the
  given Term.
- Missing Terms raise `SohrabAzinfar\Taxonomy\Exceptions\TermNotFoundException`.

## Upgrading from the old companion package

The separate `sohrabazinfar/laravel-taxonomy-spatie-media` package has been
removed. Media support now lives in the core package:

1. Remove `sohrabazinfar/laravel-taxonomy-spatie-media` from the application's
   `composer.json` and any path repository pointing to its subdirectory.
2. Require `sohrabazinfar/laravel-taxonomy`; Composer installs
   `spatie/laravel-medialibrary` automatically.
3. Update imports:

   | Old class | New class |
   |---|---|
   | `SohrabAzinfar\TaxonomyMedia\Services\TermMediaService` | `SohrabAzinfar\Taxonomy\Services\TermMediaService` |
   | `SohrabAzinfar\TaxonomyMedia\Support\MediaCollections` | `SohrabAzinfar\Taxonomy\Support\MediaCollections` |
   | `SohrabAzinfar\TaxonomyMedia\Exceptions\MediaOperationFailedException` | `SohrabAzinfar\Taxonomy\Exceptions\MediaOperationFailedException` |
   | `SohrabAzinfar\TaxonomyMedia\Exceptions\InvalidFeaturedMediaException` | `SohrabAzinfar\Taxonomy\Exceptions\InvalidFeaturedMediaException` |

4. Media rows written by the old package stored
   `model_type = SohrabAzinfar\TaxonomyMedia\Models\TermMediaOwner`. Update those
   rows to `SohrabAzinfar\Taxonomy\Models\Term` (or the configured morph alias),
   or add the old morph type string to `taxonomy-media.legacy_morph_aliases`
   while migrating:

   ```php
   'legacy_morph_aliases' => ['SohrabAzinfar\TaxonomyMedia\Models\TermMediaOwner'],
   ```

5. If you previously called `Relation::enforceMorphMap()`, add the `Term`
   mapping (or the configured `morph_alias` mapping).
6. Re-publish `taxonomy-media-config` if desired; the old configuration key and
   the `taxonomy-media-config` publish tag are preserved, with new optional
   per-collection `conversions`, `conversions_disk`, `responsive_images`, and
   conversion `fit` / `crop_position` keys.

The `TermMediaService` method signatures are preserved, with two additions:
`addMedia()` and `media()`. `TermMediaOwner` and `ReadOnlyTermBuilder` are
removed because `Term` now implements Spatie's `HasMedia` natively.

## Limitations

- No upload endpoints, authorization, media deduplication, or per-Term size
  limits beyond Spatie's configuration are provided.
- Exactly-one-featured is a service guarantee, not a database constraint.
- Row locking is a no-op on SQLite; the `FOR UPDATE` assertions run in
  server-engine CI jobs.
- Cleanup runs from a `TermDeleted` listener; if another listener throws before
  it, call `purgeOrphanedMedia()` or `purgeForTerms()` to finish the job.
- Media rows stored under a morph type not listed in `taxonomy-media` are
  invisible to the service; migrate them or add the old value to
  `legacy_morph_aliases`.
- `fit` requires both `width` and `height`, and `crop_position` is only
  available with `fit: crop`. Spatie's focal point coordinates are not exposed;
  use the configured `CropPosition` values instead.
