# Public API Contract — Initial Expectations

This document describes required capabilities, not a mandate to use the illustrative method signatures verbatim. Final signatures must be consistent, typed, documented, and covered by tests.

## Entry points
- Facade: `SohrabAzinfar\Taxonomy\Facades\Taxonomy` (confirmed in Phase 06).
- Trait: `SohrabAzinfar\Taxonomy\Concerns\HasTaxonomies`.
- Contract: `HasTaxonomiesContract`.

## Media entry points
- Native model contract: `SohrabAzinfar\Taxonomy\Models\Term` implements `Spatie\MediaLibrary\HasMedia` and uses `InteractsWithMedia`, exposing Spatie's `addMedia()`, `getMedia()`, `getFirstMedia()`, and related methods.
- Media service: `SohrabAzinfar\Taxonomy\Services\TermMediaService` exposes `addImage()`, `addAttachment()`, `addMedia()`, `images()`, `attachments()`, `media()`, `featuredImage()`, `setFeaturedImage()`, `clearFeaturedImage()`, `deleteMedia()`, `purgeForTerms()`, and `purgeOrphanedMedia()`.
- Media support utilities: `SohrabAzinfar\Taxonomy\Support\MediaCollections`.
- Media exceptions: `MediaOperationFailedException` and `InvalidFeaturedMediaException` under `SohrabAzinfar\Taxonomy\Exceptions`.
- Media configuration: `config/taxonomy-media.php`, published with the `taxonomy-media-config` tag.

See [MEDIA.md](MEDIA.md) for full signatures and behavior.

## Central API
The illustrative query is supported in final form:

```php
use SohrabAzinfar\Taxonomy\Facades\Taxonomy;

Taxonomy::terms('category')
    ->whereLanguage('fa')
    ->published()
    ->roots()
    ->orderBy('position')
    ->get();
```

`Taxonomy::terms(?string $taxonomy = null)` returns
`SohrabAzinfar\Taxonomy\Builders\TermBuilder`, which extends Laravel's
`Illuminate\Database\Eloquent\Builder`. Every result is a `Term` model, so
`get()`, `first()`, `paginate()`, `simplePaginate()`, `withTrashed()`,
`onlyTrashed()`, `orderBy()`, and the rest of the Eloquent API keep working.

### Implemented query API (Phase 06)

| Method | Behavior |
|---|---|
| `terms(?string $taxonomy = null)` | Starts a query; a supplied taxonomy is validated and scopes the query |
| `whereTaxonomy(string $taxonomy)` | Validates the taxonomy, filters and records taxonomy context |
| `whereLanguage(string $language)` | Filters by language only; no taxonomy language validation |
| `whereStatus(TermStatus\|string $status)` | Validates and filters by status |
| `published()` / `draft()` / `archived()` | Status-only sugar |
| `whereName(string $name)` / `whereSlug(string $slug)` | Exact match |
| `whereParent(Term\|int\|string\|null $parent)` | Filters by parent; `null` selects roots |
| `roots()` | Requires taxonomy context, validates hierarchy, returns roots ordered by `position`, `id` |
| `childrenOf(Term\|int\|string $term)` | Direct children ordered by `position`, `id` |
| `ancestorsOf(Term\|int\|string $term)` | Ancestors ordered root → parent |
| `descendantsOf(Term\|int\|string $term)` | Descendants ordered depth-first pre-order |
| `whereMeta(string $key, mixed $value)` | Filters by a flat metadata key; supports string, integer, finite float, and null |
| `ordered()` | Explicit `position`, `id` ordering |

Behavior notes:
- General queries are unordered until the caller orders them; only tree helpers impose their documented ordering.
- Tree helpers are scoped to the target Term's taxonomy and language. A conflicting `whereTaxonomy()` or `whereLanguage()` context raises `InvalidQueryException`.
- Traversal is delegated to `TermHierarchyService`; no second traversal engine or recursive SQL is used.
- Traversal ordering uses a bound `CASE` expression. `cursorPaginate()` is not supported for queries using that ordering; use `paginate()` or `simplePaginate()`.
- `roots()` without taxonomy context raises `InvalidQueryException`; a flat taxonomy raises `HierarchyNotSupportedException`.
- `whereMeta()` uses flat top-level keys only. Keys containing `.`, `->`, `[`, or `]` are rejected so they cannot be read as nested JSON paths. Booleans and arrays are rejected with `InvalidQueryException` because their JSON comparison is engine-dependent. `null` matches both an explicit JSON null and a missing key.

### Service-level operations (Phase 12 clarification)

The facade covers queries, metadata, lifecycle transitions, deletion, bulk operations, and cache clearing. Term creation, updates, single-Term lookup, hierarchy traversal/moves, and assignment operations are service-level APIs resolved from the container:

- `SohrabAzinfar\Taxonomy\Services\TermService`: `create(array $attributes): Term`, `find(int|string $id): ?Term`, `findOrFail(int|string $id): Term`, `update(Term $term, array $attributes): Term`.
- `SohrabAzinfar\Taxonomy\Services\TermHierarchyService`: `definition`, `assertHierarchical`, `parentOf`, `childrenOf`, `roots`, `ancestors`, `descendants`, `breadcrumbs`, `depth`, `nextPosition`, `assertParentForCreate`, `move`, `reorder`, `subtreeDepthMap`.
- `SohrabAzinfar\Taxonomy\Services\TermDeletionService`: `delete`, `restore`, `forceDelete`.
- `SohrabAzinfar\Taxonomy\Services\AssignmentService`: `terms`, `termsOf`, `attach`, `detach`, `sync`, `syncOf`, `has`.

The facade has no `create`, `update`, `find`, `findOrFail`, or `move` methods. Usage examples for these operations are in `docs/USAGE.md`.

## Metadata and lifecycle (Phase 07)

The facade delegates to `SohrabAzinfar\Taxonomy\Services\TaxonomyManager`, a thin delegator with no domain logic.

```php
Taxonomy::setMeta($term, 'color', 'blue');   // Term
Taxonomy::getMeta($term, 'color');           // mixed (null when missing)
Taxonomy::getMeta($term, 'color', 'none');   // default value
Taxonomy::removeMeta($term, 'color');        // Term
Taxonomy::meta($term);                       // array<string, mixed>

Taxonomy::publish($term);                    // Term
Taxonomy::archive($term);                    // Term

Taxonomy::delete($term);                     // void, uses TermDeletionService
Taxonomy::restore($term);                    // void
Taxonomy::forceDelete($term);                // void
```

Metadata rules:
- Values must be JSON compatible: `null`, `bool`, `int`, finite `float`, `string`, or arrays of those values, recursively. Objects, resources, and `NAN`/`INF` raise `InvalidMetadataException`.
- Keys are flat top-level strings; empty keys are rejected.
- `set` and `remove` run in a transaction with `lockForUpdate()` on the Term row and re-read the current metadata, so concurrent writes cannot silently overwrite each other.

Lifecycle rules:
- `publish()` sets `status = published`, sets `published_at` only when it is empty, and clears `archived_at`.
- `archive()` sets `status = archived`, sets `archived_at` only when it is empty, and preserves `published_at`.
- Both are idempotent: repeated calls preserve the existing timestamp.
- Status and `deleted_at` are independent: archiving never soft-deletes, and soft-deleting never archives.
- `restore()` restores only the targeted Term and does not recreate removed assignments.

`TermService::create()`/`update()` apply the same timestamp rules when `status` is supplied: explicit `published_at`/`archived_at` values always win, `published` initialises `published_at` and clears `archived_at`, `archived` initialises `archived_at`, and `draft` leaves timestamps untouched.

## Events (Phase 08)

Lifecycle events are plain classes under `SohrabAzinfar\Taxonomy\Events`. Application listeners are registered with Laravel's normal event dispatcher; the package ships no listeners and does not replace Eloquent model events.

### Vetoable pre-operation events

| Event | Payload | Behavior |
|---|---|---|
| `TermCreating` | `array<string, mixed> $attributes` | Dispatched after validation and resolution, before the row is saved. `$attributes` contains the resolved fillable attributes and may include `parent_id`. |
| `TermUpdating` | `Term $term`, `array<string, mixed> $attributes` | Dispatched after validation and status-timestamp resolution, before the model is changed. |
| `TermDeleting` | `Term $term`, `bool $force` | Dispatched before the deletion transaction starts. `$force` is `true` for `forceDelete()`. |

Call `$event->cancel()` to veto the operation. A veto throws `SohrabAzinfar\Taxonomy\Exceptions\OperationVetoedException` and no part of the operation is persisted.

### Post-operation events

All post-operation events implement `Illuminate\Contracts\Events\ShouldDispatchAfterCommit`.

| Event | Payload |
|---|---|
| `TermCreated` | `Term $term` |
| `TermUpdated` | `Term $term`, `array<string, mixed> $attributes` |
| `TermDeleted` | `Term $term`, `bool $force = false` |
| `TermAttached` | `Term $term`, `Model $model` |
| `TermDetached` | `Term $term`, `Model $model` |
| `ParentChanged` | `Term $term`, `int\|string\|null $oldParentId`, `int\|string\|null $newParentId` |
| `StatusChanged` | `Term $term`, `TermStatus $oldStatus`, `TermStatus $newStatus` |
| `Reordered` | `string $taxonomy`, `string $language`, `int\|string\|null $parentId`, `list<int\|string> $orderedIds` |

Dispatch rules:
- Post-operation events are dispatched after the service's own transaction returns. They are deferred until the outermost database transaction commits and are suppressed when the operation or an enclosing transaction rolls back.
- `TermCreated`/`TermUpdated` come from `TermService`. `TermUpdated` is followed by `StatusChanged` when the update changes the stored status.
- `StatusChanged` is also emitted by `publish()`/`archive()` only when the status actually changes. Creating a Term does not emit `StatusChanged`.
- `ParentChanged` is emitted only when `move()` changes the parent. `Reordered` is emitted only when `reorder()` changes at least one position.
- `TermAttached`/`TermDetached` are emitted only for actual pivot inserts/deletes. Re-attaching, detaching a missing assignment, and syncing an unchanged set emit nothing. `syncTerms()`/`syncTermsOf()` emit one event per added or removed Term.
- `TermDeleted` is emitted once per `delete()`/`forceDelete()` call. A cascade emits exactly one event for the requested Term, not one per descendant.
- Metadata operations, `restore()`, and query operations do not emit package events.
- Listener exceptions propagate normally; the package does not swallow them. Listeners remain application-owned.

## Bulk operations (Phase 09)

Bulk operations are exposed through the facade and `TaxonomyManager`, and are implemented by `SohrabAzinfar\Taxonomy\Services\BulkOperationService`. Every item is delegated to the corresponding single-operation service, so validation, hierarchy policies, assignment constraints, lifecycle rules, transactions, and Phase 08 events are unchanged.

```php
Taxonomy::createMany(iterable $items, bool $atomic = false): array;        // list<Term>
Taxonomy::updateMany(iterable $terms, array $attributes, bool $atomic = false): array; // list<Term>
Taxonomy::deleteMany(iterable $terms, bool $atomic = false): void;
Taxonomy::restoreMany(iterable $terms, bool $atomic = false): void;
Taxonomy::publishMany(iterable $terms, bool $atomic = false): array;       // list<Term>
Taxonomy::archiveMany(iterable $terms, bool $atomic = false): array;       // list<Term>
Taxonomy::attachMany(Model $model, iterable $terms, bool $atomic = false): int;
Taxonomy::detachMany(Model $model, iterable $terms, bool $atomic = false): int;
Taxonomy::reorder(string $taxonomy, string $language, int|string|null $parentId, array $orderedIds): void;
```

Semantics:
- `$terms` accepts `Term` instances or scalar identifiers. Identifiers are resolved including soft-deleted Terms; missing identifiers raise `TermNotFoundException` before any mutation. Duplicate identifiers are collapsed by primary key, keeping the first occurrence, so each Term is processed at most once per batch.
- `createMany()` items are the same arrays accepted by `TermService::create()`.
- `updateMany()` applies one shared attribute patch to every resolved Term. All `TermService::update()` rules apply, including immutable `taxonomy`/`language` and the rejection of `parent_id`.
- `attachMany()`/`detachMany()` return the number of newly created or removed pivot rows; duplicates and missing assignments are not counted.
- `reorder()` is the existing `TermHierarchyService::reorder()` exposed through the facade; it is always atomic and requires an exact sibling permutation.
- Empty input is a no-op and returns `[]`/`0` without emitting events.
- No `forceDeleteMany()` exists in this phase.

Atomic behavior (`$atomic`):
- `$atomic = false` (default): items run sequentially in input order. The first failure propagates and earlier changes remain applied. There is no automatic compensation.
- `$atomic = true`: the whole batch runs in one database transaction. Any failure rolls back the entire batch, including earlier items. Nested per-item transactions use Laravel savepoints.

Events:
- Bulk operations reuse the Phase 08 events, once per affected Term. `TermCreating`/`TermCreated`, `TermUpdating`/`TermUpdated` (with `StatusChanged` when the stored status changes), `TermDeleting`/`TermDeleted`, `TermAttached`/`TermDetached`, and `Reordered` are emitted per item exactly as the single-operation services define.
- `restoreMany()` emits no events, matching `restore()`.
- A cascading delete still emits exactly one `TermDeleted` for the requested Term; a Term that was already removed by another item's cascade is only reported by its own requested Term, not twice per request.
- Post-operation events remain `ShouldDispatchAfterCommit`. In atomic mode all post events are deferred to the outermost commit and suppressed on rollback, even for items processed before the failure. In non-atomic mode events for earlier successes fire before the later failure.
- Pre-operation events are dispatched during processing and may already have fired for items that a later failure rolls back.

Caching (Phase 10) is inherited automatically: bulk operations delegate to the single-operation services, so their mutations invalidate cached hierarchy reads in the same taxonomy + language scope.

## Cache (Phase 10)

Caching is optional, disabled by default, and implemented with Laravel's cache contracts. It uses the application's default cache store; no `cache.store` option, cache tags, or Redis dependency is introduced.

```php
// config/taxonomy.php
'cache' => [
    'enabled' => false,
    'ttl' => 3600,
],
```

Cached reads (only when `enabled` is `true` and `ttl > 0`):

- `TermHierarchyService::roots()`
- `TermHierarchyService::parentOf()`
- `TermHierarchyService::childrenOf()`
- `TermHierarchyService::ancestors()`
- `TermHierarchyService::descendants()`
- `TermHierarchyService::breadcrumbs()`

`depth()` is derived from the cached `ancestors()` result. The database remains the source of truth. Arbitrary `Taxonomy::terms()` Eloquent queries, `find()`, and `findOrFail()` are intentionally not cached.

Clearing APIs:

```php
Taxonomy::clearTaxonomyCache(string $taxonomy): void; // one taxonomy, all languages
Taxonomy::clearCache(): void;                         // every taxonomy
```

Semantics:

- Cache keys include the taxonomy and language, so entries from different taxonomies or languages never collide.
- Keys are versioned with opaque tokens rather than cache tags, so every standard Laravel store works. Data entries respect the configured TTL.
- Cached `null` results (for example a missing parent) are stored distinctly from a cache miss.
- Every service mutation invalidates its taxonomy + language scope: create, update, delete, force delete, restore, move, reorder, publish, archive, and metadata set/remove. Invalidation is registered for after-commit and runs after the outermost transaction commits; a rollback therefore leaves previously cached entries valid. Invalidation is registered before the corresponding post-operation event.
- `move()` invalidates the whole taxonomy + language scope, which covers the old parent, the new parent, ancestors, descendants, and breadcrumbs.
- No-op operations do not invalidate: deleting an already soft-deleted Term, reordering without a position change, and publishing/archiving without a status change.
- Bulk operations inherit invalidation through delegation to the single-operation services; `BulkOperationService` itself contains no cache logic.
- Direct Eloquent or database writes bypass package invalidation. Use the package services or call the clearing APIs when writing outside them.
- When disabling caching or changing the store at runtime, call `clearCache()` to discard entries created while caching was enabled.
- A shared cache store is required for cross-server deployments; the default file store is per-server.

## Model trait
Illustrative usage:
```php
class Post extends Model implements HasTaxonomiesContract
{
    use HasTaxonomies;
}
```
Expected capabilities:
```php
$post->attachTerm($term);
$post->detachTerm($term);
$post->syncTerms($terms);
$post->terms();
$post->termsOf('category');
```

### Implemented model integration (Phase 05)
Contract: `SohrabAzinfar\Taxonomy\Contracts\HasTaxonomiesContract`
Trait: `SohrabAzinfar\Taxonomy\Concerns\HasTaxonomies`

```php
public function terms(): MorphToMany;
public function termsOf(string $taxonomy): MorphToMany;
public function attachTerm(Term $term): bool;
public function detachTerm(Term $term): bool;
public function syncTerms(iterable $terms): void;
public function syncTermsOf(string $taxonomy, iterable $terms): void;
public function hasTerm(Term $term): bool;
```

Semantics:
- `terms()` and `termsOf()` are read-only relation entry points. Direct `attach()`/`detach()` calls on them bypass package rules and are unsupported.
- `attachTerm()` returns `true` when a pivot row is created and `false` when the assignment already exists.
- `detachTerm()` returns `true` when a pivot row is removed.
- `syncTerms()` replaces assignments only for taxonomies represented in the supplied Terms. An empty input is a no-op.
- `syncTermsOf()` replaces one taxonomy and, with an empty input, detaches only that taxonomy.
- Single-mode taxonomies allow at most one Term per model regardless of language; a second, different Term raises `SingleAssignmentViolationException`.
- Models outside a taxonomy's `models` allowlist raise `AssignmentNotAllowedException`; soft-deleted Terms cannot be attached.
- `hasTerm()` and relation reads exclude soft-deleted Terms.

Term-side reads:
```php
$term->assignedModels();                 // Collection<int, Model>
$term->assignedModelsOf(Post::class);    // Collection<int, Model>
$term->assignedModelsOf('post-alias');   // registered morph alias
```

Exceptions:
- `AssignmentNotAllowedException` — ineligible model, model not in allowlist, trashed Term, taxonomy mismatch, unsaved model during a single-mode write, or a model that could not be locked.
- `SingleAssignmentViolationException` — a single-mode taxonomy already has a Term for the model.
- `TaxonomyNotFoundException` — unknown taxonomy passed to `termsOf()` or `syncTermsOf()`.

### Deletion and restore
Term deletion is not part of the trait; use the package deletion service:

```php
app(TermDeletionService::class)->delete($term);       // applies deletion.children policy, removes pivots
app(TermDeletionService::class)->forceDelete($term);  // same, permanently
app(TermDeletionService::class)->restore($term);      // restores the Term only
```

- Direct Eloquent `$term->delete()` is not a supported assignment-aware deletion operation: it bypasses child-deletion policies and leaves pivot rows in place.
- `restore()` restores only the targeted Term. Assignments removed by `delete()`/`forceDelete()` are not recreated.
- Assignments removed by the service never delete the assigned models.

## Query capabilities
Taxonomy, language, status, name, slug, parent, root, child, ancestor, descendant, metadata, ordering, and pagination filters.

## Term operations
Create, update, soft delete, restore, force delete, publish, archive, move, reorder, metadata set/get/remove/get-all, attach/detach.

## API design principles
- Readable and IDE-friendly.
- Strong parameter and return types where practical.
- Integrate with Eloquent.
- Predictable exceptions.
- No duplicated business rules between facade and trait.
- Do not create a public method for every internal helper.
- Document stable public APIs and avoid exposing internal implementation classes.
