# Approved Decision Log

This file records decisions already approved. Do not ask the user to reconfirm them.

| ID | Decision |
|---|---|
| D-001 | Package is standalone and domain-agnostic. |
| D-002 | Taxonomy Types are defined only in configuration, never stored in DB. |
| D-003 | No runtime Taxonomy registration API. |
| D-004 | Config is validated during application boot. |
| D-005 | Terms are DB records; taxonomy types and terms are separate concepts. |
| D-006 | Each Term belongs to one language; languages have independent trees and no translation groups. |
| D-007 | Global languages/default language; per-Taxonomy allowed languages; missing language uses default; invalid language throws, no fallback. |
| D-008 | Flexible JSON-compatible metadata; no Custom Fields system. |
| D-009 | Metadata filtering is included in query API. |
| D-010 | Single-parent adjacency-list hierarchy; multiple roots; no cycles. |
| D-011 | Hierarchy enabled/disabled per Taxonomy Type. |
| D-012 | Manual ordering for roots and siblings, scoped by taxonomy and language. |
| D-013 | Eloquent polymorphic many-to-many assignments. |
| D-014 | Assignment mode per Taxonomy: `single` or `multiple`; enforce in package operations. |
| D-015 | Optional per-Taxonomy model allowlist; empty/omitted means all eligible Eloquent models. |
| D-016 | Model integration uses a contract and `HasTaxonomies` trait. |
| D-017 | Public API has central `Taxonomy` facade and model trait; both share services. |
| D-018 | Statuses are draft, published, archived; lifecycle timestamps supported. |
| D-019 | SoftDeletes are independent from archived status. |
| D-020 | Child deletion policies: restrict (default), cascade, promote. |
| D-021 | Deleting assigned Terms detaches assignments and never deletes assigned models. |
| D-022 | Cascade delete soft-deletes descendants; force delete permanently deletes descendants; restore restores only explicitly targeted Term. |
| D-023 | Slug auto-generation is supported and can be disabled per Taxonomy. |
| D-024 | Name and slug uniqueness are independently configurable and global within taxonomy + language, not sibling-scoped. |
| D-025 | Automatic slug collision receives numeric suffix; manual duplicate slug throws `DuplicateSlugException`. |
| D-026 | Spatie Laravel Media Library is a mandatory native dependency of the core package (`spatie/laravel-medialibrary` `^11.0`). `Term` implements `HasMedia` and uses `InteractsWithMedia`; media support is not a separate package. |
| D-027 | Lifecycle events include create/update/delete, attach/detach, parent change, status change, reorder. |
| D-028 | Pre-operation events can veto; successful post-operation events respect transaction/after-commit semantics. |
| D-029 | Bulk operations are included and must obey normal domain rules. |
| D-030 | Important multi-step DB operations use Laravel transactions. |
| D-031 | Configurable cache via Laravel cache contracts; Redis not mandatory; automatic invalidation. |
| D-032 | Official DB support: MySQL, MariaDB, PostgreSQL, SQLite. |
| D-033 | PHP 8.4+ and Laravel 13+. |
| D-034 | Pest tests; PHPStan/Larastan; Laravel Pint; English documentation. |
| D-035 | Core exceptions are domain-specific and messages translatable. |
| D-036 | Package name `sohrabazinfar/laravel-taxonomy`. |
| D-037 | Namespace `SohrabAzinfar\\Taxonomy`. |
| D-038 | Config file `taxonomy.php`; service provider `TaxonomyServiceProvider`. |
| D-039 | Internal Term model is fixed and cannot be replaced through config. |
| D-040 | Use a pragmatic Service-oriented architecture, not Clean Architecture. |
| D-041 | Portable name/slug uniqueness uses nullable SHA-256 key columns (`name_key`, `slug_key`) with unique indexes; `NULL` means the dimension is not enforced. Keys fold case via `mb_strtolower(..., 'UTF-8')` and trim identifiers, without rewriting stored values. |
| D-042 | Taxonomy defaults when options are omitted: `languages` = `['*']`, `slug.generate` = `true`, `unique.name` = `false`, `unique.slug` = `true`. The shipped configuration sets `unique.name` to `false`. |
| D-043 | Automatic slug generation uses the Term's resolved language as the `Str::slug()` locale; an empty result raises `InvalidTermException`. |
| D-044 | Manual slugs must match `^[a-z0-9]+(?:-[a-z0-9]+)*$`; manual duplicates raise `DuplicateSlugException`. Automatic generation is create-only; updates change the slug only when supplied. |
| D-045 | Soft-deleted Terms retain their uniqueness keys and therefore reserve their name/slug until force-deleted. |
| D-046 | Language resolution: omitted language uses the default; a language not allowed by the taxonomy (including an implicit default) raises `InvalidLanguageException`; no silent fallback. |
| D-047 | `parent_id` may be supplied on creation and through `move()`; generic `update()` rejects it so every parent change is validated. |
| D-048 | Flat taxonomies (`hierarchical = false`) reject every hierarchy operation with `HierarchyNotSupportedException`. |
| D-049 | Roots have depth `0`; breadcrumbs are root→self inclusive; descendants are depth-first pre-order ordered by `position` then `id`. |
| D-050 | `move(Term, ?Term $parent, ?int $position = null)` appends when position is omitted and normalizes both old and new sibling groups to `0..n-1`. |
| D-051 | `reorder(taxonomy, language, ?parentId, ids)` requires an exact permutation of the current sibling set. |
| D-052 | Hierarchy read and mutation logic lives in `TermHierarchyService`; deletion policies live in `TermDeletionService`. |
| D-053 | Soft deletion under `cascade` soft-deletes active descendants and keeps already-trashed descendants trashed; force delete removes the entire subtree including trashed descendants. Pivot rows are removed for every affected Term. |
| D-054 | `restrict` and `promote` consider all direct children, including soft-deleted ones; `promote` reparents them without deleting them or touching their assignments. |
| D-055 | Creation and `move()` reject soft-deleted parents; `restore()` still allows a Term whose parent remains soft-deleted. |
| D-056 | `move`, `reorder`, `promote`, cascade, and force cascade run in database transactions and roll back fully on failure. |

## Items to resolve only when their phase requires implementation
These are implementation details, not permission to reopen settled product decisions:
- ~~Exact portable uniqueness/index strategy across engines and soft-deleted rows.~~ Resolved in Phase 03 (D-041, D-045).
- ~~Exact public method signatures and class namespaces.~~ Assignment signatures resolved in Phase 05 (D-057–D-063); remaining phases add their own APIs.
- Exact event payloads and bulk event granularity, preserving approved event semantics.
- ~~Exact media collection implementation in the separate integration.~~ Resolved by the native Spatie integration (D-097–D-103).
- Exact query implementation for portable metadata filtering.
- Exact cache key and invalidation strategy.
| D-057 | Model integration is `HasTaxonomiesContract` plus the `HasTaxonomies` trait. The trait delegates to `AssignmentService`; `terms()` and `termsOf()` are read-only relations, and direct relation writes bypass package assignment rules. |
| D-058 | Only models implementing `HasTaxonomiesContract` are eligible for assignments. A taxonomy's `models` allowlist is enforced on attach and sync; empty or omitted means every eligible model is allowed. |
| D-059 | `attachTerm()` is idempotent: an existing assignment returns `false`, a new assignment returns `true`. Single mode allows at most one Term per taxonomy per model regardless of language, locks the model row with `lockForUpdate()` inside the transaction, and raises `SingleAssignmentViolationException` for a different Term. Multiple mode allows any number. |
| D-060 | Soft-deleted Terms cannot be attached and are excluded from relation reads and `hasTerm()`. Deleting a Term detaches its pivot rows and never deletes assigned models. |
| D-061 | `syncTerms()` validates the complete target set before writing and replaces only taxonomies represented in the input; `syncTerms([])` is a no-op. `syncTermsOf()` replaces one taxonomy and detaches only that taxonomy for an empty list. Unknown taxonomies and taxonomy mismatches raise the documented exceptions. |
| D-062 | Assignment inserts pre-check pivot existence, then insert. Only genuine unique-constraint violations are treated as idempotent `false`; all other database errors are rethrown. |
| D-063 | `Term::assignedModels()` and `Term::assignedModelsOf()` resolve registered morph aliases and fall back to class names. No additional language constraint is applied when reading or assigning. |
| D-064 | Single-mode assignment and synchronization require a persisted target model with a non-null primary key and a successful `lockForUpdate()` on that row. An unsaved model or a model that cannot be locked (including one hidden by a global scope) aborts with `AssignmentNotAllowedException` before any pivot write. |
| D-065 | The single-assignment concurrency guarantee requires PostgreSQL `READ COMMITTED` isolation. PostgreSQL `REPEATABLE READ` is not guaranteed safe with the current parent-row locking strategy; MySQL/MariaDB `REPEATABLE READ` remains safe. No database-level single-assignment mechanism is added in this phase. |
| D-066 | Term deletion must use `TermDeletionService`, which applies child-deletion policies and removes pivot rows. Direct Eloquent `$term->delete()` is not a supported assignment-aware deletion operation. `restore()` restores only the targeted Term and does not recreate removed assignments. |
| D-067 | The central API is the facade `SohrabAzinfar\Taxonomy\Facades\Taxonomy` with a single `terms(?string $taxonomy = null)` entry point resolving `TermQueryService`. The facade is thin, and no provider binding, alias, or extra architecture layer is added. |
| D-068 | `TermBuilder` extends Eloquent's `Builder` and is returned by `Term::newEloquentBuilder()`, so global scopes, `SoftDeletes`, and native pagination stay intact. General queries are unordered unless the caller orders them. |
| D-069 | `whereLanguage()` is a filter only; it never validates the language against a taxonomy. `roots()` requires taxonomy context and throws `InvalidQueryException` when it is missing. |
| D-070 | Tree helpers (`childrenOf`, `ancestorsOf`, `descendantsOf`) are scoped to the target Term's taxonomy and language and throw `InvalidQueryException` on a conflicting builder context. Traversal is reused from `TermHierarchyService`, and its order is preserved with a bound `CASE` expression; `cursorPaginate()` is unsupported for that ordering. |
| D-071 | Status helpers filter by status only. Timestamp-based publication and archive behavior, and metadata filtering (`whereMeta()`), remain Phase 07 scope. |
| D-072 | The facade accessor is `TaxonomyManager`, a thin delegator with no domain logic; `TermQueryService` stays query-only. `TaxonomyManager` forwards to `TermQueryService`, `TermLifecycleService`, `TermMetadataService`, and `TermDeletionService`. No provider bindings are added. |
| D-073 | Metadata uses flat top-level keys. Values must be JSON compatible (`null`, `bool`, `int`, finite `float`, `string`, arrays of those, recursively); objects, resources, `NAN`, and `INF` raise `InvalidMetadataException`. Empty keys are rejected. |
| D-074 | Metadata `set`/`remove` run in a transaction with `lockForUpdate()` on the Term row and re-read the current metadata before writing. |
| D-075 | `whereMeta()` accepts only `null`, `string`, `int`, and finite `float`. Booleans and arrays raise `InvalidQueryException`. Keys containing `.`, `->`, `[`, or `]` are rejected so a key cannot act as a nested JSON path. `null` matches explicit JSON null and missing keys. SQLite float comparison uses a parameterised `CAST(... AS REAL)` branch; other engines use a normal bound comparison. |
| D-076 | `publish()` sets status, initialises `published_at` only when empty, and clears `archived_at`. `archive()` sets status, initialises `archived_at` only when empty, and preserves `published_at`. Both are idempotent. `TermService::create()`/`update()` apply the same rules when `status` is supplied, with explicit timestamps always winning. |
| D-077 | Phase 08 events live under `SohrabAzinfar\Taxonomy\Events` and carry only the documented payload data. `TermCreating`/`TermUpdating`/`TermDeleting` are vetoable pre-operation events; `TermCreated`/`TermUpdated`/`TermDeleted`/`TermAttached`/`TermDetached`/`ParentChanged`/`StatusChanged`/`Reordered` are post-operation events. |
| D-078 | Vetoable events use the `CancelsOperation` trait with `cancel()`/`isCancelled()`. A cancelled operation throws `OperationVetoedException` before any persistence; no post-operation event is emitted. |
| D-079 | Every post-operation event implements `Illuminate\Contracts\Events\ShouldDispatchAfterCommit`. Events are dispatched after the service transaction returns and are deferred to the outermost commit; they are suppressed when the operation or an enclosing transaction rolls back. |
| D-080 | `TermDeleted` is emitted exactly once per `delete()`/`forceDelete()` call. Cascade deletion emits one event for the originally requested Term, never one event per descendant; this applies to soft and force cascade. |
| D-081 | Idempotent no-ops emit no events: duplicate attach/detach, unchanged sync sets, unchanged publish/archive status, `move()` without a parent change, and `reorder()` without a position change. `syncTerms()`/`syncTermsOf()` emit one event per actually added or removed Term. |
| D-082 | `StatusChanged` is emitted by `publish()`/`archive()` when the stored status changes and by `TermService::update()` when an update changes the stored status. Creation does not emit `StatusChanged`. |
| D-083 | Metadata operations, `restore()`, and query operations emit no package events. Eloquent model events are left untouched, and application listeners remain application-owned. Listener exceptions propagate. |
| D-084 | `Illuminate\Contracts\Events\Dispatcher` is injected into `TermService`, `TermDeletionService`, `TermHierarchyService`, `AssignmentService`, and `TermLifecycleService`. `TermQueryService`, `TaxonomyManager`, `TermMetadataService`, the facade, and the service provider are unchanged; no event registry or custom queue is added. |
| D-085 | Bulk orchestration lives in `SohrabAzinfar\Taxonomy\Services\BulkOperationService`, exposed through the facade and forwarded by the thin `TaxonomyManager` delegator. It delegates every item to the existing single-operation services and adds no domain rules. |
| D-086 | All bulk operations accept `bool $atomic = false`. Atomic mode wraps the whole batch in one database transaction and rolls back fully on failure; non-atomic mode processes items in input order, stops at the first failure, and leaves earlier changes applied. |
| D-087 | Bulk operations emit the Phase 08 per-Term events and introduce no new event types. Post-operation events follow `ShouldDispatchAfterCommit`; an atomic rollback suppresses all post events for the batch, and pre-operation events may already have fired for rolled-back items. |
| D-088 | `updateMany()` applies one shared attribute patch to every resolved Term; `TermService::update()` rules are unchanged, including immutable `taxonomy`/`language` and rejection of `parent_id`. |
| D-089 | Bulk identifiers accept `Term|int|string`, resolve including soft-deleted Terms, dedupe by primary key preserving the first occurrence, and raise `TermNotFoundException` before any mutation for missing identifiers. Empty input is a no-op. |
| D-090 | The bulk `reorder()` is the existing `TermHierarchyService::reorder()` exposed through the facade; it remains atomic and requires an exact sibling permutation. |
| D-091 | No `forceDeleteMany()` is added. Cache invalidation is deferred to Phase 10 and inherited automatically because bulk operations delegate to the single-operation services. |
| D-092 | Phase 10 caches only the six `TermHierarchyService` hierarchy reads (`roots`, `parentOf`, `childrenOf`, `ancestors`, `descendants`, `breadcrumbs`) through an internal `TaxonomyCache` using Laravel's default cache store. Keys embed taxonomy, language, and opaque version tokens instead of cache tags; no `cache.store` option or Redis dependency is added. Data entries use `cache.ttl`, and disabled caching or `ttl = 0` bypasses the cache. Invalidation rotates the taxonomy + language token and is registered with `DB::afterCommit` before the corresponding post-operation event; rollbacks do not invalidate. Bulk operations inherit invalidation through delegation. Public clearing APIs are `Taxonomy::clearTaxonomyCache()` and `Taxonomy::clearCache()`. Arbitrary Eloquent queries, `find()`, and `findOrFail()` remain uncached. |
| D-093 | Phase 11 makes the test harness engine-selectable through `DB_CONNECTION` (`sqlite` default, plus `mysql`, `mariadb`, `pgsql`) while preserving in-memory SQLite for all existing local runs. CI (`.github/workflows/ci.yml`) runs Pest on SQLite plus a MySQL 8.4 / MariaDB 11.4 / PostgreSQL 16 matrix, and runs Pint, PHPStan level 6, and Composer validation only once in the SQLite job. Engine-specific test statements are removed in favor of portable tests; `lockForUpdate()` is verified at the SQL-generation level with a driver-gated test, and real cross-process single-assignment contention remains unverified. Engines without actual passing CI evidence are reported as unverified. |
| D-094 | Phase 11 CI correction: the test harness selects connection encoding by driver — `utf8mb4` with `utf8mb4_unicode_ci` for MySQL and MariaDB, `utf8` with no MySQL collation for PostgreSQL — because Laravel forwards `charset` into the PostgreSQL DSN as `client_encoding`, and the MySQL value made every PostgreSQL connection fail. JSON object member order is not part of the metadata contract: MySQL native `JSON` normalizes member order while SQLite, MariaDB, and PostgreSQL `json` preserve insertion order, so metadata assertions compare recursively key-sorted structures with strict value/type comparison and keep list order strict; loose equality is rejected because it would also accept type changes. No production code, migration, configuration, or dependency changed. |
| D-095 | Phase 11 PostgreSQL correction: tests that deliberately trigger a database constraint violation run the failing statement inside a nested `DB::transaction()` savepoint, assert the resulting `QueryException`, and verify the outer `RefreshDatabase` transaction is still usable. PostgreSQL aborts the enclosing transaction after such a violation while SQLite, MySQL, and MariaDB do not, so this keeps one portable test that still exercises the real database-level unique constraint. No production code, migration, or constraint change. |
| D-096 | Media attaches directly to `SohrabAzinfar\Taxonomy\Models\Term` through Spatie's native `HasMedia` contract and `InteractsWithMedia` trait. Media rows store `model_type` as the Term FQCN by default or the configured `taxonomy-media.morph_alias`; no adapter model or parallel read-only builder exists. |
| D-097 | Media collections, storage disks, conversion disks, MIME allowlists, responsive images, and conversions are configured in `config/taxonomy-media.php`. The shipped defaults are `images` and `attachments`; other collection names and conversion dimensions are configuration, not hardcoded package behavior. A featured image is a `custom_properties['featured']` marker on one existing `images` row, never a duplicate row or file. |
| D-098 | `TermMediaService` provides `addImage()`, `addAttachment()`, `addMedia()`, `images()`, `attachments()`, `media()`, `featuredImage()`, `setFeaturedImage()`, `clearFeaturedImage()`, `deleteMedia()`, `purgeForTerms()`, and `purgeOrphanedMedia()`. Add and featured operations run in transactions and lock the Term row on server engines; writes that require a live Term reject a trashed Term. The featured guarantee assumes each call uses its own default transaction. |
| D-099 | Soft deletion retains media. Spatie natively removes media on Eloquent force deletion, and a `TermDeleted` listener calls `purgeOrphanedMedia()` after force deletions through `TermDeletionService` to sweep cascade or bypassed deletes. Orphan purges are computed from committed state without global scopes, include current and configured legacy morph types, and delete in chunks. Cleanup failures are logged to `taxonomy-media.cleanup.log_channel` and are not thrown. |
| D-100 | A failed add is compensated with a per-attempt internal custom-property token: only the row carrying that token is deleted, concurrent media is preserved, and compensation failures are logged while the original `MediaOperationFailedException::couldNotAdd()` is rethrown. Source files are preserved with `preservingOriginal()`. The default image allowlist excludes `image/svg+xml`. Spatie's database migration is neither duplicated nor run automatically; installation requires publishing `medialibrary-migrations` and migrating. |
| D-101 | The package is distributed as a single Composer package with `spatie/laravel-medialibrary` in `require`; there is no path repository or local dependency for media. CI runs the complete taxonomy and media suite on SQLite, MySQL 8.4, MariaDB 11.4, and PostgreSQL 16 with the Spatie extensions installed, and runs Pint, PHPStan level 6, and strict Composer validation in the SQLite quality job. |
| D-102 | An application morph alias mapped to another class is never overwritten; a warning is logged. `legacy_morph_aliases` keeps previous `model_type` values readable, deletable, and purgeable, and migrations can update old adapter morph types to `Term`. Media cleanup runs before an enclosing transaction commits, so wrapping `TermDeletionService::forceDelete()` in an outer transaction remains unsupported. |
| D-103 | The core package makes Spatie Media Library a mandatory native dependency, removes the obsolete companion media package, and migrates its service, configuration, exceptions, tests, and documentation into `SohrabAzinfar\Taxonomy`. Public service methods are preserved under the core namespace with `addMedia()` and `media()` additions; the old adapter classes are removed. Upgrade notes document namespace changes and the one-time morph-type migration or `legacy_morph_aliases` configuration for existing media rows. |
| D-104 | Taxonomy media conversions support Spatie's native `fit()` modes (`contain`, `max`, `fill`, `fill-max`, `stretch`, `crop`) through the optional `fit` conversion option, requiring both width and height. `crop_position` optionally configures Spatie `CropPosition` values with `fit: crop`; non-center positions use Spatie's `focalCropAndResize()` with the enum's offset percentages. Omitting `fit` preserves the legacy width/height behavior without cropping. Invalid media configuration raises `InvalidConfigurationException` during boot and media registration. |
