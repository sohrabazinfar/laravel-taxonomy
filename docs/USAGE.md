# Usage

This guide documents the implemented public API of `sohrabazinfar/laravel-taxonomy`. Every signature below is taken from the package source.

## API surface at a glance

The package exposes two layers:

- **Facade** — `SohrabAzinfar\Taxonomy\Facades\Taxonomy`. It delegates to `TaxonomyManager` and covers queries, metadata, lifecycle transitions, deletion, bulk operations, and cache clearing.
- **Services** — resolved from the container with `app(...)`. Term creation, updates, single-Term lookup, hierarchy traversal and moves, assignment operations, and media helpers live here.

The facade does **not** have `create`, `update`, `find`, `findOrFail`, or `move` methods. Use the services for those operations:

```php
use SohrabAzinfar\Taxonomy\Services\TermHierarchyService;
use SohrabAzinfar\Taxonomy\Services\TermService;

$terms = app(TermService::class);
$hierarchy = app(TermHierarchyService::class);
```

## Configuration

Configuration lives in `config/taxonomy.php` and is validated during boot. Only the keys documented here are accepted; unknown keys raise `InvalidConfigurationException`.

```php
return [
    'default_language' => 'en',

    'languages' => ['en', 'fa'],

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

    'cache' => [
        'enabled' => false,
        'ttl' => 3600,
    ],
];
```

### Top-level keys

| Key | Type | Default | Rules |
|---|---|---|---|
| `default_language` | string | `en` | Non-empty; must be present in `languages` |
| `languages` | list of strings | `['en']` | Non-empty, no duplicates |
| `taxonomies` | map | `category` example | Keyed by non-empty taxonomy identifier |
| `cache` | array | see below | Only `enabled` and `ttl` |

### Taxonomy keys and defaults

| Key | Type | Default | Rules |
|---|---|---|---|
| `hierarchical` | bool | `false` | Enables tree operations |
| `assignment` | string | `multiple` | `single` or `multiple` |
| `models` | list of class strings | `[]` | Empty means every eligible model is allowed |
| `languages` | list | `['*']` | `['*']` for all global languages, or a non-empty subset; `*` cannot be mixed with explicit codes |
| `slug.generate` | bool | `true` | Generate a slug from the name when omitted |
| `unique.name` | bool | `false` | Enforce name uniqueness within taxonomy + language |
| `unique.slug` | bool | `true` | Enforce slug uniqueness within taxonomy + language |
| `deletion.children` | string | `restrict` | `restrict`, `cascade`, or `promote` |

### Cache keys

| Key | Type | Default | Rules |
|---|---|---|---|
| `cache.enabled` | bool | `false` | Enables hierarchy caching |
| `cache.ttl` | int | `3600` | Non-negative seconds; `0` bypasses the cache |

Taxonomy Types are configuration only. They are never stored in the database, and there is no runtime registration API. Removing a taxonomy from configuration does not delete its stored Terms.

## Terms

Terms are created and updated through `TermService`.

```php
use SohrabAzinfar\Taxonomy\Services\TermService;

$terms = app(TermService::class);
```

### Creating a Term

```php
$term = $terms->create([
    'taxonomy' => 'category',
    'language' => 'en',          // optional; defaults to default_language
    'name' => 'News',
    'slug' => 'news',            // optional when slug.generate is enabled
    'description' => 'Latest news',
    'meta' => ['color' => 'blue'],
    'status' => 'draft',
    'parent_id' => null,         // optional, hierarchical taxonomies only
]);
```

Accepted create fields: `taxonomy`, `language`, `parent_id`, `name`, `slug`, `description`, `meta`, `status`, `position`, `published_at`, `archived_at`.

- `taxonomy` and `name` are required.
- `name` is limited to 255 characters; `slug` to 255; `description` is a nullable string; `meta` must be an array.
- `status` must be `draft`, `published`, or `archived` and defaults to `draft`.
- `position` must be a non-negative integer. When omitted, hierarchical taxonomies append after the last sibling and flat taxonomies use `0`.
- `parent_id` is accepted on create for hierarchical taxonomies and validated against existence, soft deletion, taxonomy, and language.
- Unknown fields raise `InvalidTermException`.
- `language` is resolved against the taxonomy's allowed languages. A disallowed explicit language raises `InvalidLanguageException`; there is no silent fallback.

Slug behavior:

- With `slug.generate = true` and no slug, a slug is generated from the name.
- Generated collisions append `-2`, `-3`, and so on when `unique.slug` is enabled.
- With `slug.generate = false`, a slug is required.
- A manually supplied slug is Unicode-normalized and lowercased using the same rules as generated slugs, then must match `^[\p{L}\p{N}\p{M}]+(?:-[\p{L}\p{N}\p{M}]+)*$` in lowercase; otherwise `InvalidTermException` is raised. Spaces and unsupported punctuation are not converted for manual slugs.
- A duplicate slug under `unique.slug` raises `DuplicateSlugException`. A duplicate name under `unique.name` raises `DuplicateNameException`.
- Uniqueness is scoped to taxonomy + language and includes soft-deleted Terms. The same name or slug may exist in another language.
- Updating a name does not regenerate the stored slug. A slug changes only when explicitly supplied.
- Existing stored slugs are never rewritten automatically.
- Slugs are limited to the 255-character database column. Generated slugs are safely truncated at 255 characters (without splitting UTF-8 characters), and duplicate suffixes are fitted within the same limit by shortening the base as needed. Manual slugs longer than 255 characters fail validation.
- Uniqueness is enforced through a SHA-256 key over the normalized slug, so distinct normalized slugs remain distinct even under case- or accent-insensitive database collations. `whereSlug()` uses the database connection's normal string comparison and collation.

### Finding Terms

```php
$term = $terms->find(42);            // ?Term
$term = $terms->findOrFail(42);      // Term, throws TermNotFoundException
```

Both exclude soft-deleted Terms. Use the query API with `withTrashed()` or `onlyTrashed()` for trashed records.

### Updating a Term

```php
$term = $terms->update($term, [
    'name' => 'Breaking News',
    'description' => 'Updated',
    'status' => 'published',
]);
```

Editable fields: `name`, `slug`, `description`, `meta`, `status`, `position`, `published_at`, `archived_at`.

- `taxonomy` and `language` are immutable and raise `InvalidTermException`.
- `parent_id` is rejected on update; use `TermHierarchyService::move()` instead.
- Unknown fields raise `InvalidTermException`.
- Updating the name does not regenerate the slug. A slug changes only when explicitly supplied.
- Uniqueness checks exclude the Term itself.

### Statuses and timestamps

Statuses are `draft`, `published`, and `archived`, exposed as `SohrabAzinfar\Taxonomy\Enums\TermStatus`.

Rules applied by `create()`/`update()` when `status` is supplied:

- `published` sets `published_at` only when empty and clears `archived_at`.
- `archived` sets `archived_at` only when empty and keeps `published_at`.
- `draft` leaves both timestamps untouched.
- Explicit `published_at`/`archived_at` values always win.

Status is independent of soft deletion: archiving never deletes, and deleting never archives.

## Languages

- Each Term belongs to exactly one language and one taxonomy.
- Each language has an independent Term collection and hierarchy.
- There are no translation groups or cross-language parent links.
- A taxonomy inherits all global languages with `['*']` or restricts itself to a subset.
- Omitting `language` uses `default_language`; if that language is not allowed for the taxonomy, `InvalidLanguageException` is raised.

## Hierarchy

Hierarchy is enabled per taxonomy with `hierarchical => true`. Flat taxonomies reject hierarchy operations with `HierarchyNotSupportedException`. The tree uses a single nullable `parent_id`; multiple roots are allowed and cycles are forbidden.

```php
use SohrabAzinfar\Taxonomy\Services\TermHierarchyService;

$hierarchy = app(TermHierarchyService::class);

$parent = $hierarchy->parentOf($term);           // ?Term
$children = $hierarchy->childrenOf($term);       // Collection<int, Term>
$roots = $hierarchy->roots('category', 'en');    // Collection<int, Term>
$ancestors = $hierarchy->ancestors($term);       // root -> parent
$descendants = $hierarchy->descendants($term);   // depth-first pre-order
$breadcrumbs = $hierarchy->breadcrumbs($term);   // ancestors + the Term
$depth = $hierarchy->depth($term);               // root is 0
```

Ordering is scoped to taxonomy + language + parent. Children, roots, and traversal results are ordered by `position`, then `id`.

### Moving a Term

```php
$moved = $hierarchy->move($term, $newParent, 0); // position is optional
$moved = $hierarchy->move($term, null);          // move to root
```

- `move(Term $term, ?Term $parent, ?int $position = null): Term`.
- The move runs in a transaction and renumbers the old and new sibling groups.
- Moving into itself or a descendant raises `CircularHierarchyException`.
- A trashed parent or a taxonomy/language mismatch raises `InvalidParentException`.

### Reordering siblings

```php
$hierarchy->reorder('category', 'en', $parentId, [$third, $first, $second]);
```

`reorder(string $taxonomy, string $language, int|string|null $parentId, array $orderedIds): void` requires the exact set of sibling identifiers. An incomplete or foreign set raises `InvalidParentException`. It is always transactional and a no-op order emits no event.

### Child deletion policy

Configured per taxonomy as `deletion.children`:

- `restrict` (default): deleting a Term with children raises `InvalidParentException`.
- `cascade`: soft delete or force delete the Term and all descendants.
- `promote`: move direct children to the deleted Term's parent, then delete the Term.

Deletion is described in [Deleting and restoring Terms](#deleting-and-restoring-terms).

## Assignments

Models opt in by implementing `HasTaxonomiesContract` and using the `HasTaxonomies` trait:

```php
use Illuminate\Database\Eloquent\Model;
use SohrabAzinfar\Taxonomy\Concerns\HasTaxonomies;
use SohrabAzinfar\Taxonomy\Contracts\HasTaxonomiesContract;

final class Post extends Model implements HasTaxonomiesContract
{
    use HasTaxonomies;
}
```

Trait methods:

```php
$post->terms();                          // MorphToMany<Term>
$post->termsOf('category');              // MorphToMany<Term>
$post->attachTerm($term);                // bool: true when a pivot row was created
$post->detachTerm($term);                // bool: true when a pivot row was removed
$post->syncTerms([$a, $b]);              // void
$post->syncTermsOf('category', [$a]);    // void
$post->hasTerm($term);                   // bool
```

Term-side reads:

```php
$term->assignedModels();                 // Collection<int, Model>
$term->assignedModelsOf(Post::class);    // Collection<int, Model>
$term->assignedModelsOf('post');         // registered morph alias
```

Rules:

- `assignment => 'single'` allows at most one Term from that taxonomy per model, regardless of language. A second, different Term raises `SingleAssignmentViolationException`.
- Re-attaching the same Term is idempotent and returns `false`.
- A model outside the taxonomy's `models` allowlist raises `AssignmentNotAllowedException`; an empty allowlist allows every eligible model.
- Soft-deleted Terms cannot be attached.
- `syncTerms()` replaces assignments only for taxonomies present in the input. `syncTermsOf()` replaces one taxonomy and, with an empty input, detaches only that taxonomy.
- `terms()` and `termsOf()` are read-only entry points. Calling `attach()`/`detach()` on the relation bypasses package rules and is unsupported.
- `hasTerm()` and relation reads exclude soft-deleted Terms.
- Assignment writes lock the model row in single mode. Direct cross-process contention is not automated by the test suite; see [Limitations](#limitations).

## Query API

`Taxonomy::terms(?string $taxonomy = null)` returns `SohrabAzinfar\Taxonomy\Builders\TermBuilder`, which extends Eloquent's `Builder`. Results are `Term` models, so `get()`, `first()`, `paginate()`, `simplePaginate()`, `withTrashed()`, `onlyTrashed()`, and the rest of the Eloquent API keep working.

```php
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;

$terms = Taxonomy::terms('category')
    ->whereLanguage('en')
    ->published()
    ->orderBy('position')
    ->get();
```

| Method | Behavior |
|---|---|
| `whereTaxonomy(string $taxonomy)` | Validates the taxonomy and scopes the query |
| `whereLanguage(string $language)` | Filters by language; no taxonomy language validation |
| `whereStatus(TermStatus\|string $status)` | Validates and filters by status |
| `published()` / `draft()` / `archived()` | Status shortcuts |
| `whereName(string $name)` / `whereSlug(string $slug)` | Exact match |
| `whereParent(Term\|int\|string\|null $parent)` | Filters by parent; `null` selects roots |
| `whereMeta(string $key, mixed $value)` | Filters by a flat metadata key |
| `roots()` | Requires taxonomy context; roots ordered by `position`, `id` |
| `childrenOf(Term\|int\|string $term)` | Direct children ordered by `position`, `id` |
| `ancestorsOf(Term\|int\|string $term)` | Ancestors ordered root → parent |
| `descendantsOf(Term\|int\|string $term)` | Descendants in depth-first pre-order |
| `ordered()` | Adds `position`, `id` ordering |

Notes:

- General queries are unordered until you order them. Only tree helpers impose ordering.
- Tree helpers are scoped to the target Term's taxonomy and language; a conflicting context raises `InvalidQueryException`.
- `roots()` without taxonomy context raises `InvalidQueryException`; a flat taxonomy raises `HierarchyNotSupportedException`.
- Tree traversal uses a bound `CASE` ordering. `cursorPaginate()` is not supported for queries using that ordering; use `paginate()` or `simplePaginate()`.


### Multilingual Unicode slugs

Slug generation preserves native Unicode letters and numbers instead of
transliterating them into ASCII. It applies NFC normalization, lowercases
scripts that support case, preserves decimal digits in any script (including
Persian and Arabic-Indic digits), and uses `-` as the separator.

| Input | Generated slug |
|---|---|
| `گردشگری ایران` | `گردشگری-ایران` |
| `سفر به ایران ۱۴۰۵` | `سفر-به-ایران-۱۴۰۵` |
| `السياحة في إيران` | `السياحة-في-إيران` |
| `أخبار إيران` | `أخبار-إيران` |
| `תיירות באיראן` | `תיירות-באיראן` |
| `Новости России` | `новости-россии` |
| `Hello World` | `hello-world` |
| `سفر به ایران 2026` | `سفر-به-ایران-2026` |

- Whitespace, punctuation, and zero-width/half-space characters are collapsed
  into single `-` separators; leading and trailing separators are trimmed from
  generated slugs.
- Arabic and Hebrew diacritics and Latin/Cyrillic combining diacritics are
  removed while preserving base letters; combining marks meaningful to other
  scripts (for example Indic vowel marks) are preserved.
- Persian and Arabic character variants such as `ی`/`ي` and `ک`/`ك` are kept as
  distinct native characters rather than unified or transliterated.
- If normalization leaves no letters or numbers, generated slug creation raises
  `InvalidTermException`; invalid UTF-8 is treated the same way.
- Manual slugs use the same Unicode normalization, diacritic removal, zero-width
  handling, and lowercasing rules, but must already use `-` between segments and
  contain no unsupported punctuation or spaces.
- MySQL/MariaDB connections should use `utf8mb4` (the Laravel default) so
  four-byte Unicode characters are stored without truncation. The shipped
  `terms` migration defines `slug` as `varchar(255)` with a lookup index and a
  separate 64-character hashed unique key (`slug_key`) for collation-independent
  uniqueness.

## Metadata

Metadata is stored in the nullable `meta` JSON column. Keys are flat top-level strings.

```php
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;

$term = Taxonomy::setMeta($term, 'color', 'blue'); // Term
$color = Taxonomy::getMeta($term, 'color');        // mixed, null when missing
$color = Taxonomy::getMeta($term, 'color', 'none');// default value
$term = Taxonomy::removeMeta($term, 'color');      // Term
$all = Taxonomy::meta($term);                      // array<string, mixed>
```

Value rules:

- Allowed: `null`, `bool`, `int`, finite `float`, `string`, and arrays of those values, recursively.
- Rejected with `InvalidMetadataException`: objects, resources, `NAN`, `INF`, and empty keys.
- `set` and `remove` run in a transaction with `lockForUpdate()` on the Term row, re-reading the current metadata before writing.

Filtering:

```php
Taxonomy::terms('category')->whereMeta('color', 'blue')->get();
Taxonomy::terms('category')->whereMeta('ratio', 2.0)->get();
Taxonomy::terms('category')->whereMeta('note', null)->get();
```

`whereMeta()` accepts `string`, `int`, finite `float`, and `null`. Booleans and arrays raise `InvalidQueryException`. Keys containing `.`, `->`, `[`, or `]` are rejected so a key cannot act as a nested JSON path. `null` matches both an explicit JSON null and a missing key.

JSON object member order is not guaranteed across engines (MySQL normalizes it). Metadata values are compared by key, never by position.

## Lifecycle

```php
$term = Taxonomy::publish($term); // status published, published_at set when empty, archived_at cleared
$term = Taxonomy::archive($term); // status archived, archived_at set when empty, published_at kept
```

Both are idempotent: repeated calls preserve existing timestamps. Neither emits an event when the status does not change.

## Deleting and restoring Terms

Use `TermDeletionService` (or the facade helpers) so child policies and assignment cleanup apply:

```php
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;
use SohrabAzinfar\Taxonomy\Services\TermDeletionService;

Taxonomy::delete($term);                          // soft delete
Taxonomy::restore($term);                         // restore this Term only
Taxonomy::forceDelete($term);                     // permanent delete

app(TermDeletionService::class)->delete($term);
```

Semantics:

- `delete()` soft-deletes the Term and, under `cascade`, all descendants; it removes their assignments.
- `forceDelete()` permanently deletes the Term and, under `cascade`, all descendants, deepest first; it removes their assignments.
- `restore()` restores only the targeted Term. Descendants are not restored and removed assignments are not recreated.
- Deleting an assigned Term detaches its assignments; assigned models are never deleted.
- Multi-step deletion is transactional.
- Deleting an already soft-deleted Term is an idempotent no-op: no re-stamp, no event, no cache invalidation.

Direct Eloquent `$term->delete()` and `$term->forceDelete()` bypass these rules and are not supported.

## Events

All events live in `SohrabAzinfar\Taxonomy\Events`. The package ships no listeners; register your own with Laravel's dispatcher.

### Vetoable pre-operation events

| Event | Constructor payload |
|---|---|
| `TermCreating` | `array $attributes` |
| `TermUpdating` | `Term $term`, `array $attributes` |
| `TermDeleting` | `Term $term`, `bool $force = false` |

Call `$event->cancel()` to veto. A veto throws `OperationVetoedException` before anything is persisted, and no post-operation event is emitted. Inspect with `isCancelled()`.

```php
use SohrabAzinfar\Taxonomy\Events\TermCreating;

Event::listen(TermCreating::class, function (TermCreating $event): void {
    if (($event->attributes['slug'] ?? null) === 'reserved') {
        $event->cancel();
    }
});
```

### Post-operation events

All implement `Illuminate\Contracts\Events\ShouldDispatchAfterCommit`.

| Event | Constructor payload |
|---|---|
| `TermCreated` | `Term $term` |
| `TermUpdated` | `Term $term`, `array $attributes` |
| `TermDeleted` | `Term $term`, `bool $force = false` |
| `TermAttached` | `Term $term`, `Model $model` |
| `TermDetached` | `Term $term`, `Model $model` |
| `ParentChanged` | `Term $term`, `int\|string\|null $oldParentId`, `int\|string\|null $newParentId` |
| `StatusChanged` | `Term $term`, `TermStatus $oldStatus`, `TermStatus $newStatus` |
| `Reordered` | `string $taxonomy`, `string $language`, `int\|string\|null $parentId`, `list<int\|string> $orderedIds` |

Dispatch rules:

- Post-operation events are deferred until the outermost transaction commits and are suppressed on rollback.
- `StatusChanged` is emitted only when the stored status actually changes; creation does not emit it.
- `ParentChanged` is emitted only when `move()` changes the parent; `Reordered` only when a position changes.
- A cascade delete emits exactly one `TermDeleted` for the requested Term, not one per descendant.
- Metadata operations, `restore()`, and queries emit no package events.
- Listener exceptions propagate; the package does not swallow them.

## Bulk operations

Bulk methods live on the facade and delegate to `BulkOperationService`, so every item obeys the single-operation rules.

```php
Taxonomy::createMany(iterable $items, bool $atomic = false): array;
Taxonomy::updateMany(iterable $terms, array $attributes, bool $atomic = false): array;
Taxonomy::deleteMany(iterable $terms, bool $atomic = false): void;
Taxonomy::restoreMany(iterable $terms, bool $atomic = false): void;
Taxonomy::publishMany(iterable $terms, bool $atomic = false): array;
Taxonomy::archiveMany(iterable $terms, bool $atomic = false): array;
Taxonomy::attachMany(Model $model, iterable $terms, bool $atomic = false): int;
Taxonomy::detachMany(Model $model, iterable $terms, bool $atomic = false): int;
Taxonomy::reorder(string $taxonomy, string $language, int|string|null $parentId, array $orderedIds): void;
```

Semantics:

- Identifiers accept `Term`, `int`, or `string` and are resolved including soft-deleted Terms. Missing identifiers raise `TermNotFoundException` before any mutation. Duplicates are collapsed by primary key.
- `updateMany()` applies one shared patch; all `update()` rules apply.
- `attachMany()`/`detachMany()` return the number of pivot rows created or removed.
- Empty input is a no-op returning `[]` or `0`.
- There is no `forceDeleteMany()`.
- `$atomic = false` (default): items run in input order; the first failure propagates and earlier changes remain.
- `$atomic = true`: the whole batch runs in one transaction and rolls back entirely on failure.
- Events are the Phase 08 events, once per affected Term. Atomic rollback suppresses all post events for the batch.
- Cache invalidation is inherited from the single-operation services.

## Cache

```php
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;

Taxonomy::clearTaxonomyCache('category'); // one taxonomy, all languages
Taxonomy::clearCache();                   // every taxonomy
```

Cached reads (only when `cache.enabled` is `true` and `ttl > 0`):

- `TermHierarchyService::roots()`
- `parentOf()`, `childrenOf()`, `ancestors()`, `descendants()`, `breadcrumbs()`

`depth()` derives from the cached ancestors. Arbitrary `Taxonomy::terms()` queries, `find()`, and `findOrFail()` are not cached.

Invalidation:

- These mutations invalidate the taxonomy + language scope: create, update, delete, force delete, restoring a trashed Term, move, a reorder that changes positions, a status change, and metadata set/remove.
- Invalidation is registered for after-commit; a rollback leaves cached entries valid.
- `move()` invalidates the whole taxonomy + language scope.
- No-op operations do not invalidate.
- Direct Eloquent or database writes bypass invalidation; use the services or the clearing APIs.
- Keys are versioned with opaque tokens, so every standard Laravel store works without cache tags.

## Exceptions

| Exception | Raised for |
|---|---|
| `TaxonomyNotFoundException` | Unknown taxonomy identifier |
| `TermNotFoundException` | Missing Term identifier |
| `InvalidTermException` | Validation failure, unknown/immutable/deferred fields, invalid slug |
| `DuplicateSlugException` | Duplicate slug under enabled slug uniqueness |
| `DuplicateNameException` | Duplicate name under enabled name uniqueness |
| `InvalidParentException` | Missing/trashed/incompatible parent, children exist, invalid reorder set |
| `CircularHierarchyException` | Self-parent or descendant-parent move, detected cycle |
| `HierarchyNotSupportedException` | Hierarchy operation on a flat taxonomy |
| `AssignmentNotAllowedException` | Ineligible model, allowlist miss, trashed Term, scope mismatch, unsaved/unlockable model |
| `SingleAssignmentViolationException` | Second Term in a single-assignment taxonomy |
| `InvalidLanguageException` | Disallowed explicit or default language |
| `InvalidMetadataException` | Invalid metadata key or non-JSON-compatible value |
| `InvalidQueryException` | Missing/conflicting query context, invalid metadata filter |
| `InvalidConfigurationException` | Invalid package configuration at boot |
| `OperationVetoedException` | A pre-operation event was cancelled |

## Media

`Term` implements `Spatie\MediaLibrary\HasMedia` and uses Spatie's
`InteractsWithMedia`, so native Spatie methods are available on every Term.
Media configuration lives in `config/taxonomy-media.php`, and
`SohrabAzinfar\Taxonomy\Services\TermMediaService` provides transaction,
row-locking, featured-image, and deletion-cleanup helpers.

See [MEDIA.md](MEDIA.md) for installation of Spatie's migration, collections,
disks, conversions and fit modes, crop positions, the service API, native
Spatie usage, morph maps, exceptions, and upgrade notes.

## Limitations

- The package is not published on Packagist and has no tagged release; install from the Git repository.
- Real cross-process contention for single-mode assignment is not automated; only the locking SQL is verified.
- Direct Eloquent writes bypass package rules, events, and cache invalidation.
- Metadata keys are flat; nested JSON path filtering is intentionally unsupported.
- `whereMeta(..., null)` matches both an explicit JSON null and a missing key.
- JSON object member order is not guaranteed.
- `cursorPaginate()` is unsupported for tree-traversal ordering.
- A shared cache store is required for multi-server deployments.
- There is no `forceDeleteMany()`.
- PostgreSQL `REPEATABLE READ` isolation is not guaranteed safe for single-mode assignment (see `docs/DECISIONS.md`, D-065).
- SEO, permissions, audit logging, import/export, routes, and UI are out of scope.
- Media upload endpoints, deduplication, and per-Term size limits beyond Spatie configuration are out of scope.
