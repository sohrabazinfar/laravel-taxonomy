# Usage

This guide documents the implemented public API of
`sohrabazinfar/laravel-taxonomy-spatie-media`. Every signature below is taken
from the package source.

## API surface

Resolve the service from the container:

```php
use SohrabAzinfar\TaxonomyMedia\Services\TermMediaService;

$media = app(TermMediaService::class);
```

| Method | Returns |
|---|---|
| `addImage(Term $term, string $path, ?string $name = null, ?string $fileName = null)` | `Media` |
| `addAttachment(Term $term, string $path, ?string $name = null, ?string $fileName = null)` | `Media` |
| `images(Term $term)` | `MediaCollection<int, Media>` |
| `attachments(Term $term)` | `MediaCollection<int, Media>` |
| `featuredImage(Term $term)` | `?Media` |
| `setFeaturedImage(Term $term, Media\|int\|string $media)` | `Media` |
| `clearFeaturedImage(Term $term)` | `void` |
| `deleteMedia(Term $term, Media\|int\|string $media)` | `void` |
| `purgeForTerms(array $termIds)` | `int` |
| `purgeOrphanedMedia()` | `int` |

## Collections

The integration registers two Spatie collections on every Term:

- `images` — image files.
- `attachments` — documents and other files.

Constants are available in `SohrabAzinfar\TaxonomyMedia\Support\MediaCollections`:

```php
MediaCollections::IMAGES;            // 'images'
MediaCollections::ATTACHMENTS;       // 'attachments'
MediaCollections::FEATURED_PROPERTY; // 'featured'
```

Each collection has a configurable disk and MIME allowlist. See
[Configuration](#configuration).

## Adding images and attachments

```php
$image = $media->addImage($term, storage_path('app/public/cover.jpg'));
$image = $media->addImage(
    $term,
    storage_path('app/public/cover.jpg'),
    name: 'Cover',
    fileName: 'cover.jpg',
);

$attachment = $media->addAttachment($term, storage_path('app/public/spec.pdf'));
```

- `$path` must be an existing readable file. A missing or unreadable file
  raises `MediaOperationFailedException::fileMissing()`.
- The caller's source file is preserved (`preservingOriginal()`); the service
  never deletes the file you pass in.
- `$name` sets the media display name; `$fileName` sets the stored file name.
- The MIME type is checked against the collection allowlist. A rejected file
  raises `MediaOperationFailedException::couldNotAdd()`, wrapping Spatie's
  `FileUnacceptableForCollection`.
- The add runs in a transaction and locks the Term row on server databases, so
  it cannot race a concurrent force delete into leaving media behind.
- If the add fails after creating a media row, the service deletes only that
  row. It tags the attempt internally and never deletes media added by another
  request. A failed add does not leave an orphan row or file.
- If compensation itself fails, the failure is logged and the original add
  exception is rethrown, so the caller still sees the real cause.
- Adding media to a soft-deleted Term raises `TermNotFoundException`.

## Listing media

```php
foreach ($media->images($term) as $image) {
    echo $image->getUrl();
}

$attachmentCount = $media->attachments($term)->count();
```

Both methods return Spatie's `MediaCollection`, so the normal Spatie helpers
are available on each item.

## Featured image

A featured image is a logical marker, not a third collection. The service sets
`custom_properties['featured'] = true` on one existing `images` row. Featuring
an image does **not** add a media row or a stored file.

```php
$image = $media->addImage($term, storage_path('app/public/cover.jpg'));

$featured = $media->setFeaturedImage($term, $image);
$featured = $media->featuredImage($term); // ?Media

$media->clearFeaturedImage($term);
```

`setFeaturedImage()`:

- Runs in a database transaction and locks the Term row with `lockForUpdate()`
  on server databases. The Term must not be soft deleted.
- Accepts a `Media` instance or a media identifier.
- Requires the target to be an `images` item belonging to the given Term.
  Anything else raises `InvalidFeaturedMediaException`.
- Clears the marker on the other images of that Term, so at most one image is
  featured.
- Returns the refreshed target media.

`clearFeaturedImage()` clears the marker on every image of the Term and also
requires a non-trashed Term.

The one-featured rule is enforced by the service, not by a database constraint.
Concurrent featured changes are serialized by the Term row lock when each call
runs in its own default transaction. If you wrap the call in an outer
`REPEATABLE READ` transaction, the outer snapshot can predate the lock; on
PostgreSQL such a transaction may also raise a serialization failure. Use the
default isolation level, or retry the transaction, when two requests may feature
images on the same Term concurrently. SQLite ignores row locks.

## Deleting a single media item

```php
$media->deleteMedia($term, $image);
```

The item must belong to the given Term; otherwise
`MediaOperationFailedException::mediaNotFound()` is raised. Deleting the media
row also removes its stored files through Spatie's observer. The Term may be
soft deleted, so its media can still be cleaned up; a Term that no longer exists
raises `TermNotFoundException`.

## Term deletion behavior

Media cleanup is tied to force deletion through the core deletion service:

```php
use SohrabAzinfar\Taxonomy\Services\TermDeletionService;

app(TermDeletionService::class)->forceDelete($term);
```

- **Soft delete:** media rows and files are retained. They are available again
  after `restore()`. Write operations that require a live Term (`addImage`,
  `addAttachment`, `setFeaturedImage`, `clearFeaturedImage`) are rejected while
  the Term is trashed.
- **Force delete:** after the delete commits, the service purges media whose
  Term no longer exists. It does not rely on a pre-delete snapshot.
- **Force cascade delete:** every deleted descendant is swept. A child moved
  out of the subtree before the delete still exists, so its media is kept. A
  child created concurrently after the subtree is computed also still exists,
  so its media is kept rather than swept.
- **Force delete with `promote`:** the children are reparented and survive, so
  only the deleted Term's media is purged.
- **Force delete with `restrict`:** the deletion is rejected while children
  exist, so no media is removed.
- **Direct Eloquent delete:** `$term->forceDelete()` bypasses the package
  events, so cleanup does not run at that moment. The orphaned media is swept by
  the next force delete through `TermDeletionService`, or you can call
  `purgeForTerms()` / `purgeOrphanedMedia()` explicitly.

`purgeForTerms(array $termIds)` permanently deletes media for the given Term
identifiers inside a transaction; it does not verify that the Term still exists,
so pass only ids you intend to purge. `purgeOrphanedMedia()` deletes every media
item whose Term row no longer exists.

Because the Term is already deleted when cleanup runs, a cleanup failure is
logged and not thrown. Configure the channel with
`taxonomy-media.cleanup.log_channel`; `null` uses the application default.

Two cleanup caveats:

- Files are removed per media row while the purge transaction is open. If a
  later row fails, the database deletes roll back but earlier files are already
  gone. The log entry includes how many items were deleted before the failure.
- Cleanup runs from `TermDeleted`, before an enclosing transaction commits. If
  you wrap `TermDeletionService::forceDelete()` in an outer transaction and it
  rolls back, media rows can return while files are already gone. Do not wrap
  the deletion service in an outer transaction.

## Configuration

Publish the configuration with:

```bash
php artisan vendor:publish --tag=taxonomy-media-config
```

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
    'legacy_morph_aliases' => [],
];
```

| Key | Type | Default | Meaning |
|---|---|---|---|
| `collections.images.disk` | `?string` | `null` | `null` uses `media-library.disk_name`; otherwise a disk name |
| `collections.images.mime_types` | `list<string>` | image list above | Allowlist enforced by Spatie; empty allows any |
| `collections.attachments.disk` | `?string` | `null` | Same as images |
| `collections.attachments.mime_types` | `list<string>` | document list above | Allowlist enforced by Spatie; empty allows any |
| `cleanup.log_channel` | `?string` | `null` | Log channel for post-commit cleanup failures |
| `morph_alias` | `?string` | `null` | Optional short morph type for media rows |
| `legacy_morph_aliases` | `list<string>` | `[]` | Previous aliases kept readable and purgeable |

The default image allowlist deliberately excludes `image/svg+xml`. SVG can
carry active content, and serving an unsanitized upload inline can enable
stored XSS. Add it only if your application sanitizes SVGs and serves them with
a restrictive `Content-Security-Policy` and `Content-Disposition`.

The configured disk must exist in `config/filesystems.php`.

## How media is stored

Core `Term` is final and does not implement Spatie's `HasMedia`. The integration
uses an adapter model,
`SohrabAzinfar\TaxonomyMedia\Models\TermMediaOwner`, which:

- uses the `terms` table and the Term primary key;
- implements `HasMedia`;
- registers the `images` and `attachments` collections.

By default, media rows store:

- `model_type` = `SohrabAzinfar\TaxonomyMedia\Models\TermMediaOwner`, or the
  configured `morph_alias`
- `model_id` = the Term primary key

Do not call `$term->addMedia()` or `$term->media()`; they do not exist. Use
`TermMediaService`. The adapter is a read-only handle for Spatie, not a second
Term API: `save()`, `update()`, `delete()`, `forceDelete()`, and query-builder
mutations (`TermMediaOwner::query()->delete()`, `->update()`, `insert()`) throw
`LogicException`, because writing through it would bypass core validation,
policies, and events. Instance deletes throw before Spatie's `deleting` listener
runs, so a rejected delete preserves the Term's media rows and files.

Overriding the adapter's morph class to return `Term::class` does not work:
Spatie resolves `$media->model` and calls `HasMedia` methods on it, and core
`Term` does not implement them. The adapter class (or its registered alias) is
the stored morph type by design.

### Morph maps

By default `model_type` is the adapter FQCN, which works even when the
application calls `Relation::enforceMorphMap()` without listing the adapter: the
adapter returns its own class name and Spatie resolves that class directly.

To store a shorter type, set `taxonomy-media.morph_alias` and either let the
provider register the alias or include it yourself:

```php
use Illuminate\Database\Eloquent\Relations\Relation;
use SohrabAzinfar\TaxonomyMedia\Models\TermMediaOwner;

Relation::morphMap(['term-media' => TermMediaOwner::class]);
```

```php
// config/taxonomy-media.php
'morph_alias' => 'term-media',
```

If the configured alias is not registered, the adapter falls back to its FQCN,
so media operations keep working. An alias that is already mapped to a
different class is left untouched and a warning is logged; the integration does
not overwrite application morph relations.

Changing the alias after media exists does not rewrite existing `model_type`
values. Add every previous alias to `taxonomy-media.legacy_morph_aliases` so
orphan purges still see those rows, and migrate them when convenient:

```php
'legacy_morph_aliases' => ['term-media-v1'],
```

Media reads, featured-image changes, per-item deletes, and purge operations all
include configured legacy aliases, so rows written under an old alias remain
usable until you migrate them.

## Exceptions

### `SohrabAzinfar\TaxonomyMedia\Exceptions\MediaOperationFailedException`

Extends `RuntimeException`.

- `fileMissing($path)` — the source file does not exist or is not readable.
- `couldNotAdd($path, $collection, $previous)` — the add failed; the previous
  exception is attached.
- `mediaNotFound($identifier, $termId)` — the media does not belong to the Term.

Missing Terms raise the core
`SohrabAzinfar\Taxonomy\Exceptions\TermNotFoundException` from media lookups and
from write operations that require a live Term.

### `SohrabAzinfar\TaxonomyMedia\Exceptions\InvalidFeaturedMediaException`

Extends `InvalidArgumentException`. Raised when the target is not an image of
the given Term.

## Limitations

- No image conversions or responsive images are registered. Add them in your
  application if needed; this package intentionally keeps the adapter minimal.
- Exactly-one-featured is a service guarantee, not a database constraint. Row
  locking serializes concurrent calls on server engines when each call uses its
  own default transaction; see the featured-image caveat above.
- Row locking is a no-op on SQLite; the `FOR UPDATE` assertions are skipped
  there and run in the server-engine CI jobs.
- No media deduplication, per-Term size limits, authorization, or upload
  endpoints are provided.
- Direct Eloquent force deletes do not trigger cleanup; orphaned media is swept
  by the next service force delete or by an explicit purge call.
- Cleanup runs from a `TermDeleted` listener. If another listener throws before
  it, cleanup is skipped; call `purgeOrphanedMedia()` or `purgeForTerms()` to
  finish the job.
- Cleanup runs before an enclosing transaction commits. Do not wrap
  `TermDeletionService::forceDelete()` in an outer transaction; a rollback can
  restore media rows after their files were already removed.
- A failure part way through a purge rolls back the database deletes but cannot
  restore files removed for earlier rows. Cleanup failures are logged with the
  count already deleted.
- Media reads, featured changes, per-item deletes, and purges use the current
  morph type plus any aliases listed in `legacy_morph_aliases`. A row stored
  under an alias you did not list is invisible to the service; migrate those
  rows or add the alias.
