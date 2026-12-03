# Development Status

This file is the factual progress tracker. Update it only after actual repository inspection or completed work.

## Overall
- Current phase: Phase 13 — Optional Media Integration (implementation complete)
- Overall status: Phase 13 COMPLETE — merged to `main` through PR #1 (merge commit `a2bc33b6fd7d662515229f991b15621a8f847a7e`) and verified by post-merge CI run `47056251631`. No Git tag, GitHub Release, Packagist publication, or media repository split has been performed; release and distribution work remains pending separate authorization.
- Last verified update: 2026-12-03

## Phase status
| Phase | Status | Verification |
|---|---|---|
| 01 Package Foundation | COMPLETE | 21 Pest tests passed; Pint passed; PHPStan level 6 passed |
| 02 Database and Term Model | COMPLETE | 59 Pest tests passed; Pint passed; PHPStan level 6 passed |
| 03 Language and Slug Management | COMPLETE | 107 Pest tests passed; Pint passed; PHPStan level 6 passed; Composer valid |
| 04 Hierarchy | COMPLETE | 145 Pest tests passed; Pint passed; PHPStan level 6 passed; Composer valid |
| 05 Eloquent Assignments | COMPLETE | 189 Pest tests passed; Pint passed; PHPStan level 6 passed; Composer valid |
| 06 Query API | COMPLETE | 218 Pest tests passed; Pint passed; PHPStan level 6 passed; Composer valid |
| 07 Metadata and Lifecycle | COMPLETE | 264 Pest tests passed; Pint passed; PHPStan level 6 passed; Composer valid |
| 08 Events and Transactions | COMPLETE | 288 Pest tests passed; Pint passed; PHPStan level 6 passed; Composer valid |
| 09 Bulk Operations | COMPLETE | 331 Pest tests passed; Pint passed; PHPStan level 6 passed; Composer valid |
| 10 Caching | COMPLETE | 362 Pest tests passed; Pint passed; PHPStan level 6 passed; Composer valid |
| 11 Database Compatibility and Quality | COMPLETE | Local: 365 Pest tests passed, Pint passed, PHPStan level 6 passed, Composer valid. CI run `46719551322`: SQLite, MySQL 8.4, MariaDB 11.4, and PostgreSQL 16 all passed |
| 12 Documentation and Release | COMPLETE | Local: 365 Pest tests passed, Pint passed, PHPStan level 6 passed, Composer valid. CI run `46722041048`: all four engines passed |
| 13 Optional Media Integration | COMPLETE | Merged via PR #1 (merge commit `a2bc33b6fd7d662515229f991b15621a8f847a7e`). Post-merge CI run `47056251631`: core 365 passed (975 assertions) on SQLite, MySQL 8.4, MariaDB 11.4, and PostgreSQL 16; media SQLite 47 passed + 3 expected skips (123 assertions), media MySQL 8.4, MariaDB 11.4, and PostgreSQL 16 50 passed each (129 assertions). Row-locking and concurrency tests passed on all three server engines. Pint, PHPStan level 6, and strict Composer validation passed. Release and distribution pending |

## Update policy
For each completed task record:
- Date
- Phase/task
- Files created/modified
- Commands actually executed
- Test and quality-check results
- Known limitations
- Commit/reference if available

Never mark a phase complete based on code inspection alone when execution is required.

## Progress log

### 2026-11-29 — Phase 01 Package Foundation

Status: `COMPLETE`

Files created:
- `composer.json`
- `.gitignore`
- `phpunit.xml`
- `pint.json`
- `phpstan.neon.dist`
- `config/taxonomy.php`
- `src/TaxonomyServiceProvider.php`
- `src/Exceptions/InvalidConfigurationException.php`
- `src/Support/ConfigValidator.php`
- `tests/Pest.php`
- `tests/TestCase.php`
- `tests/Feature/ServiceProviderTest.php`
- `tests/Unit/ConfigValidatorTest.php`
- `docs/DEVELOPMENT_STATUS.md` (modified)

Environment:
- PHP 8.4.28 installed user-locally from Ubuntu ondrej packages extracted under `~/.local/php84`, launched by `~/.local/bin/php84`. No system PHP package was installed, removed, or replaced; the base image had no PHP.
- Composer 2.11.3 installed as `~/.local/bin/composer.phar`, launched by `~/.local/bin/composer84`.
- Installed dependencies: `laravel/framework` 13.44.1, `orchestra/testbench` 11.3.0, `pestphp/pest` 5.3.7, `larastan/larastan` 3.15.0, `laravel/pint` 1.32.3.

Commands executed and actual results:
- `composer84 validate --strict` → `./composer.json is valid`.
- `composer84 install --no-interaction` → completed; autoload files generated.
- `php84 vendor/bin/pest` → 21 passed (58 assertions).
- `php84 vendor/bin/pint --test` → passed.
- `php84 vendor/bin/phpstan analyse --no-progress` → `[OK] No errors` at level 6.

Verification notes:
- Provider discovery metadata is asserted from `composer.json` (`extra.laravel.providers`), and the provider boots under Testbench.
- Configuration merge is asserted through the booted application.
- Configuration publishing is asserted through the registered `taxonomy-config` publish mapping; the mapping's source resolves to `config/taxonomy.php`.
- Boot-time validation covers the approved schema keys `hierarchical`, `slug.generate`, `unique.name`, `unique.slug`, `deletion.children`, `languages => ['*']`, and `cache.enabled`/`cache.ttl` with no `cache.store`.

Known limitations:
- No real-application `vendor:publish` execution was performed; only the registered publish mapping was verified.
- Database engines (MySQL, MariaDB, PostgreSQL, SQLite) and CI were not exercised in this phase; they belong to Phase 11.
- Repository is not under Git, so no commit reference exists.
- `composer.lock` is generated locally and intentionally ignored for this package.

### 2026-11-29 — Phase 02 Database and Term Model

Status: `COMPLETE`

Files created:
- `database/migrations/2026_11_29_000001_create_terms_table.php`
- `database/migrations/2026_11_29_000002_create_termables_table.php`
- `src/Enums/TermStatus.php`
- `src/Models/Term.php`
- `src/Services/TermService.php`
- `src/Exceptions/TaxonomyNotFoundException.php`
- `src/Exceptions/TermNotFoundException.php`
- `src/Exceptions/InvalidTermException.php`
- `tests/Feature/TermMigrationTest.php`
- `tests/Feature/TermModelTest.php`
- `tests/Feature/TermServiceTest.php`

Files modified:
- `composer.json` (added `illuminate/database` and `illuminate/validation` at `^13.0`)
- `src/TaxonomyServiceProvider.php` (registers package migrations)
- `tests/TestCase.php` (SQLite in-memory database environment)
- `tests/Pest.php` (`RefreshDatabase` for feature tests)
- `docs/DATABASE.md` (documents the implemented pivot naming and integer-key limitation)
- `docs/DEVELOPMENT_STATUS.md`

Commands executed and actual results:
- `composer84 require illuminate/database:^13.0 illuminate/validation:^13.0 --no-interaction` → completed; no new packages needed.
- `php84 vendor/bin/pest` → 59 passed (142 assertions).
- `php84 vendor/bin/pint --test` → passed.
- `php84 vendor/bin/phpstan analyse --no-progress` → `[OK] No errors` at level 6.

Verification notes:
- `terms` and `termables` are created through the provider's `loadMigrationsFrom` registration, proven by `RefreshDatabase` running them in feature tests.
- `terms` indexes verified: `(taxonomy, language)`, `(taxonomy, language, status)`, `(taxonomy, language, parent_id)`, `(taxonomy, language, slug)`, `(taxonomy, language, name)`, and `(parent_id)`.
- `termables` verified: polymorphic index `(termable_type, termable_id)` and unique constraint `(term_id, termable_type, termable_id)`.
- Both migrations roll back and re-apply successfully on SQLite.
- `Term` is `final`, uses `SoftDeletes`, and casts `status` to `TermStatus`, `meta` to array, `position`/`parent_id` to integer, and timestamps to `Carbon`.
- `TermService::create()` validates required fields, rejects unknown/protected fields, rejects `parent_id`, and applies `status = draft` and `position = 0` defaults.
- `TermService::update()` allows only `name`, `slug`, `description`, `meta`, `status`, `position`, `published_at`, `archived_at`; it rejects `taxonomy`/`language` as immutable, rejects `parent_id`, and rejects unknown or protected fields.
- Soft delete, restore, and force delete are tested separately; soft deleting a parent succeeds while a child references it, and force deleting a parent with children raises a query exception from the restrictive foreign key.

Known limitations:
- Only SQLite was exercised locally; MySQL, MariaDB, and PostgreSQL verification remains in Phase 11.
- Name and slug uniqueness is not enforced yet; it is Phase 03 scope.
- Hierarchy operations, assignment policies, query builder, metadata API, events, transactions, and cache are not implemented.
- The pivot uses integer-based morph keys; models with non-integer primary keys are unsupported.
- Repository is not under Git, so no commit reference exists.

### 2026-11-29 — Phase 03 Term Validation, Language & Slug Rules

Status: `COMPLETE`

Files created:
- `database/migrations/2026_11_29_000003_add_uniqueness_keys_to_terms_table.php`
- `src/Support/TaxonomyDefinition.php`
- `src/Support/TaxonomyRegistry.php`
- `src/Support/SlugGenerator.php`
- `src/Exceptions/InvalidLanguageException.php`
- `src/Exceptions/DuplicateSlugException.php`
- `src/Exceptions/DuplicateNameException.php`
- `tests/Unit/TaxonomyRegistryTest.php`
- `tests/Unit/SlugGeneratorTest.php`
- `tests/Feature/LanguageRulesTest.php`
- `tests/Feature/SlugRulesTest.php`
- `tests/Feature/UniquenessTest.php`

Files modified:
- `src/Services/TermService.php` (language resolution, slug generation/validation, uniqueness enforcement; constructor now takes `TaxonomyRegistry` and `SlugGenerator`)
- `src/Models/Term.php` (`name_key`/`slug_key` documented as properties; still non-fillable)
- `config/taxonomy.php` (`unique.name` set to `false` per approved configuration)
- `tests/Pest.php` (shared `termPayload`/`termService` helpers)
- `tests/Feature/TermServiceTest.php` (slug-omitted case now expects generation)
- `tests/Feature/TermMigrationTest.php` (asserts new columns and unique indexes)
- `docs/DATABASE.md`, `docs/DECISIONS.md`, `docs/DEVELOPMENT_STATUS.md`

Commands executed and actual results:
- `php84 vendor/bin/pest` → 107 passed (222 assertions).
- `php84 vendor/bin/pint --test` → passed.
- `php84 vendor/bin/phpstan analyse --no-progress` → `[OK] No errors` at level 6.
- `composer84 validate --strict` → `./composer.json is valid`.

Verification notes:
- Defaults when taxonomy options are omitted: `languages = ['*']`, `slug.generate = true`, `unique.name = false`, `unique.slug = true`.
- Omitted language resolves to `taxonomy.default_language`; disallowed or unknown languages, including an implicit default not allowed by the taxonomy, raise `InvalidLanguageException` with no fallback.
- Generated slugs use the resolved language as the `Str::slug()` locale and receive deterministic suffixes (`news`, `news-2`, `news-3`); an empty generated slug raises `InvalidTermException`.
- Manual slugs are validated against `^[a-z0-9]+(?:-[a-z0-9]+)*$`; manual duplicates raise `DuplicateSlugException`.
- Name/slug uniqueness is scoped to taxonomy + language through SHA-256 keys normalized with `mb_strtolower(..., 'UTF-8')` and `trim()`. Enabled dimensions store a key and have a unique index; disabled dimensions store `NULL`, which all four engines treat as distinct.
- Case-insensitive name collision (`News` vs `news`) is rejected when name uniqueness is enabled; the same name/slug is allowed in another language.
- Soft-deleted Terms keep their keys and reserve their values until force-deleted.
- Database-level uniqueness was exercised by inserting a duplicate `slug_key` and observing a `QueryException`.

Known limitations:
- Only SQLite was exercised locally. MySQL, MariaDB, and PostgreSQL behavior (NULL-distinct uniqueness, hashed-key indexes) is reasoned from documented engine semantics but was not executed; Phase 11 owns that verification.
- Enabling a uniqueness rule after rows exist does not retroactively constrain them until those rows are saved.
- Concurrent inserts that bypass application checks surface as a database unique-constraint error; no retry is implemented.
- Uniqueness keys are opaque hashes and must be maintained by `TermService`.
- Hierarchy, assignment policies, query builder, metadata API, events, transactions, and cache remain unimplemented.
- Repository is not under Git, so no commit reference exists.

### 2026-11-29 — Phase 04 Hierarchy Management

Status: `COMPLETE`

Files created:
- `src/Services/TermHierarchyService.php`
- `src/Services/TermDeletionService.php`
- `src/Exceptions/InvalidParentException.php`
- `src/Exceptions/CircularHierarchyException.php`
- `src/Exceptions/HierarchyNotSupportedException.php`
- `tests/Unit/TaxonomyDefinitionHierarchyTest.php`
- `tests/Feature/HierarchyQueryTest.php`
- `tests/Feature/HierarchyMoveTest.php`
- `tests/Feature/HierarchyReorderTest.php`
- `tests/Feature/HierarchyDeletionTest.php`

Files modified:
- `src/Models/Term.php` (`parent` and `children` relations; `parent_id` still non-fillable)
- `src/Support/TaxonomyDefinition.php` (`hierarchical`, `deletionChildren`)
- `src/Support/TaxonomyRegistry.php` (resolves `hierarchical` and `deletion.children`)
- `src/Services/TermService.php` (accepts validated `parent_id` on create; root and child positions append within a hierarchical taxonomy; `update()` still rejects `parent_id`)
- `tests/Pest.php` (hierarchy and deletion service helpers)
- `tests/Feature/TermServiceTest.php` (creation with a valid parent; missing parent rejection)
- `docs/DATABASE.md`, `docs/DECISIONS.md`, `docs/DEVELOPMENT_STATUS.md`

Commands executed and actual results:
- `php84 vendor/bin/pest` → 145 passed (310 assertions).
- `php84 vendor/bin/pint --test` → passed.
- `php84 vendor/bin/phpstan analyse --no-progress` → `[OK] No errors` at level 6.
- `composer84 validate --strict` → `./composer.json is valid`.

Verification notes:
- `parent`/`children` relations added; `parent()` uses `withTrashed()`, `children()` excludes soft-deleted rows and orders by `position`, then `id`.
- Roots, ancestors, descendants, breadcrumbs, and depth are implemented with iterative portable queries; depth starts at `0`; descendants are depth-first pre-order.
- Cycle prevention rejects self-parenting and descendant-parent moves with `CircularHierarchyException`; parent scope mismatches raise `InvalidParentException`.
- Flat taxonomies reject hierarchy reads and writes with `HierarchyNotSupportedException`, and reject `parent_id` on creation.
- `move()` and `reorder()` normalize positions to `0..n-1` in both affected groups and require an exact sibling permutation respectively.
- Deletion policies verified: `restrict` blocks while active or soft-deleted children exist; `promote` reparents all direct children including soft-deleted ones without touching assignments; `cascade` soft-deletes active descendants and keeps already-trashed descendants trashed.
- Force cascade removes the whole subtree, including soft-deleted descendants, deepest-first to satisfy the restrictive self foreign key.
- Pivot rows are deleted for every affected Term on both soft and force delete.
- `restore()` restores only the requested Term.
- Transaction rollback was verified for `move` and for `promote` by forcing a model save failure mid-operation and asserting no partial changes persisted.

Known limitations:
- Only SQLite was exercised locally. MySQL, MariaDB, and PostgreSQL were not run; Phase 11 owns that verification.
- Ancestor and descendant traversal issues one query per level, so very deep trees cost more queries; no recursive CTE optimization.
- Positions are normalized with sequential updates rather than a bulk statement.
- Assignment APIs remain unimplemented; Phase 04 only removes `termables` rows for deleted Terms.
- No events, metadata APIs, bulk operations, query builder, or cache.
- Repository is not under Git, so no commit reference exists.

### 2026-11-29 — Phase 05 Eloquent Assignments

Status: `COMPLETE`

Files created:
- `src/Contracts/HasTaxonomiesContract.php`
- `src/Concerns/HasTaxonomies.php`
- `src/Services/AssignmentService.php`
- `src/Exceptions/AssignmentNotAllowedException.php`
- `src/Exceptions/SingleAssignmentViolationException.php`
- `tests/Support/Models/Post.php`
- `tests/Support/Models/Video.php`
- `tests/Support/Models/PlainModel.php`
- `tests/database/migrations/2026_11_29_000100_create_test_models_tables.php`
- `tests/Feature/AssignmentTraitTest.php`
- `tests/Feature/AssignmentRulesTest.php`
- `tests/Feature/AssignmentDeletionTest.php`
- `tests/Unit/TaxonomyAssignmentConfigTest.php`

Files modified:
- `src/Support/TaxonomyDefinition.php` (`assignment`, `models`, `allowsModel()`, `isSingleAssignment()`)
- `src/Support/TaxonomyRegistry.php` (resolves `assignment` and `models` with validation)
- `src/Models/Term.php` (`assignedModels()`, `assignedModelsOf()`)
- `tests/TestCase.php` (loads test-only migrations)
- `tests/Pest.php` (`assignmentService()` helper)
- `tests/Unit/ConfigValidatorTest.php` (model allowlist validation cases)
- `config/taxonomy.php` (verified the `assignment`/`models` keys and defaults)
- `docs/PUBLIC_API.md`, `docs/DATABASE.md`, `docs/DECISIONS.md`, `docs/DEVELOPMENT_STATUS.md`

Commands executed and actual results:
- `php84 vendor/bin/pest` → 185 passed (422 assertions).
- `php84 vendor/bin/pint --test` → passed.
- `php84 vendor/bin/phpstan analyse --no-progress` → `[OK] No errors` at level 6.
- `composer84 validate --strict` → `./composer.json is valid`.

Verification notes:
- `HasTaxonomiesContract` is the only model eligibility gate; the trait delegates every operation to `AssignmentService`.
- `attachTerm()` returns `true` for a new pivot row and `false` for an existing assignment. It pre-checks existence, inserts, and treats only genuine unique-constraint violations (SQLSTATE `23505`, MySQL/MariaDB `1062`, SQLite `19` with a unique message) as idempotent `false`; other database errors are rethrown.
- Single mode enforces at most one Term per taxonomy per model, regardless of language. The model row is locked with `lockForUpdate()` inside the transaction, and a different Term raises `SingleAssignmentViolationException`.
- Multiple mode permits any number of Terms from the same taxonomy.
- Model allowlists are enforced on attach and sync. Empty/omitted `models` allows every model implementing the contract; a model outside the list raises `AssignmentNotAllowedException`.
- Soft-deleted Terms cannot be attached; relation reads and `hasTerm()` exclude them. Term deletion removes pivot rows and never deletes assigned models.
- `syncTerms()` validates the full target set before writing and replaces only taxonomies represented in the input; `syncTerms([])` is a no-op. `syncTermsOf()` replaces one taxonomy and detaches only that taxonomy when given an empty list.
- Polymorphic assignments were exercised across `Post` and `Video`; `Term::assignedModels()` and `assignedModelsOf()` resolve registered morph aliases and fall back to class names.
- Test models are isolated under `tests/Support/Models` and their tables are created by a test-only migration loaded from `TestCase::defineDatabaseMigrations()`.

Known limitations:
- Only SQLite was exercised locally. MySQL, MariaDB, and PostgreSQL behavior, including real row-lock contention for single mode, remains Phase 11 work. SQLite ignores `lockForUpdate()`.
- `terms()` and `termsOf()` are read-only APIs. Calling `->attach()` or `->detach()` directly on the relation bypasses assignment rules; the package does not expose a custom write-safe relation.
- The pivot uses integer-based morph keys, so models with non-integer primary keys are unsupported.
- Pivot rows are not foreign-keyed to assigned models; deleting an assigned model directly can leave stale pivot rows until they are cleaned up by the application.
- `assignedModels()` issues one query per distinct morph type.
- No query builder, metadata API, events, bulk operations, or cache yet.
- Repository is not under Git, so no commit reference exists.

### 2026-11-29 — Phase 05 hardening: single-mode lock verification

Status: `COMPLETE`

Files created:
- `tests/Support/Models/ScopedPost.php`

Files modified:
- `src/Services/AssignmentService.php` (`lockModel()` rejects a non-scalar/absent key and a lock that returns no row)
- `src/Exceptions/AssignmentNotAllowedException.php` (`unsavedModel()`, `unlockableModel()`)
- `tests/Feature/AssignmentRulesTest.php` (unsaved model, global-scope-hidden model, and post-hardening single/multiple behavior)
- `docs/DATABASE.md`, `docs/PUBLIC_API.md`, `docs/DECISIONS.md` (D-064–D-066), `docs/DEVELOPMENT_STATUS.md`

Commands executed and actual results:
- `php84 vendor/bin/pest` → 189 passed (435 assertions).
- `php84 vendor/bin/pint --test` → passed.
- `php84 vendor/bin/phpstan analyse --no-progress` → `[OK] No errors` at level 6.
- `composer84 validate --strict` → `./composer.json is valid`.

Verification notes:
- `lockModel()` now throws `AssignmentNotAllowedException::unsavedModel()` when the model has no scalar primary key, and `AssignmentNotAllowedException::unlockableModel()` when `lockForUpdate()->first()` returns `null` (missing row or excluded by a global scope). Both checks run inside the existing transaction and before the existing-assignment check and pivot insert; the lock ordering is unchanged.
- Tests confirm no pivot row is written for an unsaved model in single-mode attach or sync, and for a model hidden by a global scope.
- Existing single-mode success, idempotent reattach, multi-language enforcement, and multiple-mode behavior remain covered and pass.

Known limitations:
- PostgreSQL `READ COMMITTED` is required for the single-assignment guarantee; `REPEATABLE READ` is not safe with the current parent-row locking strategy. This is documented and not enforced by code in this phase.
- SQLite ignores `lockForUpdate()`; real lock contention is still only verifiable on a server engine in Phase 11.
- Direct Eloquent `$term->delete()` bypasses pivot cleanup and child-deletion policies; only `TermDeletionService` is supported.

### 2026-11-29 — Phase 06 Query API

Status: `COMPLETE`

Files created:
- `src/Builders/TermBuilder.php`
- `src/Services/TermQueryService.php`
- `src/Facades/Taxonomy.php`
- `src/Exceptions/InvalidQueryException.php`
- `tests/Feature/TaxonomyFacadeTest.php`
- `tests/Feature/QueryFilterTest.php`
- `tests/Feature/QueryTreeTest.php`
- `tests/Feature/QueryPaginationTest.php` (added in pagination remediation)

Files modified:
- `src/Models/Term.php` (`newEloquentBuilder()` returns `TermBuilder`)
- `docs/PUBLIC_API.md` (final facade namespace and query API)
- `docs/ARCHITECTURE.md` (`Facades/` in the source tree)
- `docs/DECISIONS.md` (D-067–D-071)
- `docs/DEVELOPMENT_STATUS.md`

Commands executed and actual results:
- `php84 vendor/bin/pest` → 218 passed (516 assertions), after the pagination remediation.
- `php84 vendor/bin/pint --test` → passed.
- `php84 vendor/bin/phpstan analyse --no-progress` → `[OK] No errors` at level 6.
- `composer84 validate --strict` → `./composer.json is valid`.

Verification notes:
- The documented chain `Taxonomy::terms('category')->whereLanguage('fa')->published()->roots()->orderBy('position')->get()` is executed by a test and returns a `Term`.
- `TermQueryService` only validates the optional taxonomy context and returns `Term::query()`; the facade has one method and no provider binding.
- `Term::newEloquentBuilder()` returns `TermBuilder`, so `Term::query()` and every existing service keep native scopes, SoftDeletes, and pagination. Tests confirm default exclusion of trashed Terms plus working `withTrashed()` and `onlyTrashed()`.
- Filters: taxonomy (validated), language (filter only), status (enum or raw value, validated against `TermStatus`), exact name, exact slug, and parent (Term, scalar, or `null` for roots). Composition is tested.
- General queries carry no ordering until requested; `ordered()` applies `position`, `id`.
- `roots()` requires taxonomy context (`InvalidQueryException`), validates hierarchy (`HierarchyNotSupportedException` for flat taxonomies), and orders by `position`, `id`.
- Tree helpers reuse `TermHierarchyService` traversal, scope to the target Term's taxonomy and language, and reject conflicting builder context with `InvalidQueryException`. Traversal order is preserved through a bound `CASE` expression, with identifiers passed as bindings rather than interpolated.
- Empty ancestor/descendant traversal returns an empty result set rather than dropping the constraint.
- Pagination is covered by `tests/Feature/QueryPaginationTest.php`: a plainly filtered, explicitly ordered `paginate()` through the facade asserting total, per-page, page 1 and page 2 contents, and the complete ordering; default exclusion of soft-deleted Terms from results and `total()`; `withTrashed()->paginate()` including trashed rows with the correct total; and `simplePaginate()` across pages 1–3 including `hasMorePages()` and `currentPage()`. The traversal-ordered `paginate()` case remains in `QueryTreeTest.php`.

Known limitations:
- Only SQLite was exercised locally; MySQL, MariaDB, and PostgreSQL remain Phase 11 work.
- `cursorPaginate()` is not supported for queries using `CASE`-based traversal ordering; this is documented in `PUBLIC_API.md`.
- `ancestorsOf()`/`descendantsOf()` fetch identifiers through `TermHierarchyService` before querying, so they issue extra queries per level; deep trees cost more.
- Metadata filtering (`whereMeta()`) and timestamp-based publication/archive behavior are Phase 07 scope.
- No events, bulk operations, or cache yet.
- Repository is not under Git, so no commit reference exists.

### 2026-11-29 — Phase 07 Metadata and Lifecycle

Status: `COMPLETE`

Files created:
- `src/Services/TermMetadataService.php`
- `src/Services/TermLifecycleService.php`
- `src/Services/TaxonomyManager.php`
- `src/Exceptions/InvalidMetadataException.php`
- `tests/Feature/MetadataOperationsTest.php`
- `tests/Feature/MetadataQueryTest.php`
- `tests/Feature/StatusLifecycleTest.php`
- `tests/Feature/TermStatusTimestampTest.php`
- `tests/Feature/SoftDeleteLifecycleTest.php`

Files modified:
- `src/Builders/TermBuilder.php` (`whereMeta()`, SQLite float comparison branch)
- `src/Services/TermService.php` (`applyStatusTimestamps()` on create and status updates)
- `src/Facades/Taxonomy.php` (accessor now `TaxonomyManager`; lifecycle/metadata docblocks)
- `src/Exceptions/InvalidQueryException.php` (`invalidMetaKey()`, `unsupportedMetaValue()`)
- `tests/Feature/TaxonomyFacadeTest.php` (accessor assertion updated to `TaxonomyManager`)
- `docs/PUBLIC_API.md`, `docs/DATABASE.md`, `docs/DECISIONS.md` (D-072–D-076), `docs/DEVELOPMENT_STATUS.md`

Commands executed and actual results:
- `php84 vendor/bin/pest` → 264 passed (614 assertions).
- `php84 vendor/bin/pint --test` → passed.
- `php84 vendor/bin/phpstan analyse --no-progress` → `[OK] No errors` at level 6.
- `composer84 validate --strict` → `./composer.json is valid`.

Verification notes:
- `TaxonomyManager` is a thin delegator only; `TermQueryService` was not changed and remains query-only. No provider binding was added.
- Metadata CRUD is exposed as `setMeta`/`getMeta`/`removeMeta`/`meta` and validated recursively; objects, resources, `NAN`, `INF`, and empty keys are rejected with `InvalidMetadataException`. Nested arrays, booleans, and null round-trip through the JSON column.
- Metadata writes lock the Term row inside a transaction and re-read the current metadata before saving.
- `whereMeta()` supports string, integer, finite float, and null. Booleans and arrays raise `InvalidQueryException`; keys containing `.`, `->`, `[`, `]` are rejected. Filters compose with taxonomy/status filters and respect SoftDeletes.
- SQLite float comparison required one engine branch: `CAST(json_extract(...) AS REAL) = CAST(? AS REAL)` with the value bound, because SQLite returns `REAL` while PDO binds floats as text. Other engines use the normal bound comparison; no value is interpolated into SQL.
- `publish()` and `archive()` are idempotent: repeated calls preserve the existing `published_at`/`archived_at`. Publishing clears `archived_at`; archiving preserves `published_at`.
- `TermService::create()`/`update()` initialise timestamps by status while explicit supplied timestamps win. Draft leaves timestamps untouched.
- Status and SoftDeletes are proven independent, and `restore()` restores only the targeted Term without recreating assignments.
- Soft delete, restore, force delete, `onlyTrashed()`, and `withTrashed()` are exercised through the facade and delegate to `TermDeletionService`.

Known limitations:
- Only SQLite was exercised locally. MySQL, MariaDB, and PostgreSQL metadata filtering, including the non-SQLite float branch, remain Phase 11 verification.
- Metadata keys are flat; nested JSON path filtering is intentionally unsupported.
- `null` metadata filtering cannot distinguish an explicit JSON null from a missing key.
- Locking is a no-op on SQLite; real contention is verifiable only on a server engine in Phase 11.
- No events, bulk operations, or cache yet.
- Repository is not under Git, so no commit reference exists.

### 2026-11-30 — Phase 08 Events and Transactions

Status: `COMPLETE`

Files created:
- `src/Events/Concerns/CancelsOperation.php`
- `src/Events/TermCreating.php`
- `src/Events/TermCreated.php`
- `src/Events/TermUpdating.php`
- `src/Events/TermUpdated.php`
- `src/Events/TermDeleting.php`
- `src/Events/TermDeleted.php`
- `src/Events/TermAttached.php`
- `src/Events/TermDetached.php`
- `src/Events/ParentChanged.php`
- `src/Events/StatusChanged.php`
- `src/Events/Reordered.php`
- `src/Exceptions/OperationVetoedException.php`
- `tests/EventTestCase.php`
- `tests/Feature/Events/EventDispatchTest.php`
- `tests/Feature/Events/EventVetoTest.php`
- `tests/Feature/Events/EventTransactionTest.php`

Files modified:
- `src/Services/TermService.php` (creation/update events, update status-change event, `resolveStatus()` helper)
- `src/Services/TermDeletionService.php` (deleting/deleted events, one cascade event, soft-deleted refresh)
- `src/Services/TermHierarchyService.php` (`ParentChanged` and `Reordered` events with no-op suppression)
- `src/Services/AssignmentService.php` (`TermAttached`/`TermDetached` for attach, detach, sync, and syncOf)
- `src/Services/TermLifecycleService.php` (`StatusChanged` only on real transitions)
- `tests/Pest.php` (event recorder helper; `Feature` binding scoped to direct files so `Feature/Events` uses `EventTestCase`)
- `docs/PUBLIC_API.md`, `docs/DECISIONS.md` (D-077–D-084), `docs/DEVELOPMENT_STATUS.md`

Commands executed and actual results:
- `php84 vendor/bin/pest` → 288 passed (748 assertions).
- `php84 vendor/bin/pint --test` → passed.
- `php84 vendor/bin/phpstan analyse --no-progress --memory-limit=1G` → `[OK] No errors` at level 6.
- `composer84 validate --strict --no-check-publish` → `./composer.json is valid`.

Verification notes:
- `TermCreating`, `TermUpdating`, and `TermDeleting` support `$event->cancel()`; a veto throws `OperationVetoedException` before persistence and suppresses post events.
- `TermCreated`, `TermUpdated`, `TermDeleted`, `TermAttached`, `TermDetached`, `ParentChanged`, `StatusChanged`, and `Reordered` implement `Illuminate\Contracts\Events\ShouldDispatchAfterCommit`.
- `Dispatcher` is constructor-injected into the five event-emitting services. `TermQueryService`, `TaxonomyManager`, `TermMetadataService`, the facade, and the service provider were not changed.
- Cascade deletion emits exactly one `TermDeleted` event for the requested Term on both soft and force cascade.
- Idempotent no-ops emit no events: duplicate attach/detach, unchanged sync sets, unchanged publish/archive status, same-parent moves, and same-order reorders.
- After-commit tests use real listeners with an enclosing transaction and verify deferred dispatch; rollback suppression is verified for create, move, and delete; listener exceptions propagate.
- `EventTestCase` keeps `RefreshDatabase` migration registration but removes the wrapping transaction (empty `connectionsToTransact()` and a per-test in-memory refresh) so after-commit events can be observed with real listeners.

Known limitations:
- Only SQLite was exercised locally. Server-engine commit/rollback behavior remains Phase 11 verification.
- Listener ordering follows Laravel dispatcher registration order and is not part of the package contract.
- `TermDeleted` for a force delete carries the requested Term instance, which no longer exists in the database; listeners must not rely on reloading it.
- Metadata operations, `restore()`, and query operations intentionally emit no package events.
- Eloquent model events remain untouched; consumers may still listen to them independently.
- Repository is not under Git, so no commit reference exists.

### 2026-11-30 — Phase 09 Bulk Operations

Status: `COMPLETE`

Files created:
- `src/Services/BulkOperationService.php`
- `tests/Feature/Bulk/BulkCreateUpdateTest.php`
- `tests/Feature/Bulk/BulkDeleteRestoreTest.php`
- `tests/Feature/Bulk/BulkStatusTest.php`
- `tests/Feature/Bulk/BulkAssignmentTest.php`
- `tests/Feature/Bulk/BulkReorderTest.php`
- `tests/Feature/Bulk/BulkEventTest.php`

Files modified:
- `src/Services/TaxonomyManager.php` (inject `BulkOperationService`; nine forwarding methods)
- `src/Facades/Taxonomy.php` (nine `@method` annotations)
- `tests/Pest.php` (`bulkService()` helper; `Feature/Bulk` bound to `EventTestCase`)
- `docs/PUBLIC_API.md`, `docs/DECISIONS.md` (D-085–D-091), `docs/DEVELOPMENT_STATUS.md`

Commands executed and actual results:
- `php84 vendor/bin/pest` → 331 passed (870 assertions).
- `php84 vendor/bin/pint --test` → passed.
- `php84 vendor/bin/phpstan analyse --no-progress --memory-limit=1G` → `[OK] No errors` at level 6.
- `composer84 validate --strict --no-check-publish` → `./composer.json is valid`.

Verification notes:
- `BulkOperationService` delegates each item to `TermService`, `TermDeletionService`, `TermLifecycleService`, `AssignmentService`, and `TermHierarchyService`; no domain service was modified.
- `createMany`, `updateMany`, `deleteMany`, `restoreMany`, `publishMany`, `archiveMany`, `attachMany`, `detachMany`, and `reorder` are exposed through the facade; no `forceDeleteMany`.
- `updateMany()` applies one shared patch. `TermService::update()` still rejects `parent_id` and immutable fields.
- Identifiers accept `Term|int|string`, resolve including soft-deleted Terms, dedupe by primary key, and raise `TermNotFoundException` before mutation.
- `$atomic = true` wraps the batch in one transaction; `false` stops at the first failure leaving earlier changes applied. Both are tested.
- Per-Term Phase 08 events are preserved. Atomic rollback suppresses all post events; non-atomic failures emit events for earlier successes. After-commit deferral is tested with real listeners and an enclosing transaction.
- Bulk `reorder` reuses the existing atomic hierarchy reorder and emits `Reordered` only on real change.
- Deletion tests cover a parent+descendant batch in both input orders under `cascade` (one `TermDeleted` per requested Term, both trashed), `restrict` input-order behavior, repeated identifiers (one event), and atomic rollback with event suppression. An already soft-deleted Term is an idempotent no-op (see the correction entry below).
- Empty input is a no-op for every bulk operation.

Known limitations:
- Only SQLite was exercised locally; server-engine savepoint/commit behavior remains Phase 11 verification.
- Non-atomic partial failures are intentional and leave earlier changes applied; there is no compensation or returned per-item result list.
- `updateMany()` uses a single shared patch; per-Term patches require repeated `update()` calls.
- Bulk loops issue per-item queries; identifier resolution is the only batched query. This is accepted to avoid raw bulk SQL that would bypass events and constraints.
- Caching is not implemented until Phase 10; bulk paths will inherit invalidation through delegation.
- Repository is not under Git, so no commit reference exists.

### 2026-11-30 — Phase 09 correction: idempotent soft delete

Status: `COMPLETE`

Files modified:
- `src/Services/TermDeletionService.php` (`delete()` returns early when the Term is already trashed, before `TermDeleting` dispatch and before any mutation).
- `tests/Feature/Events/EventDispatchTest.php` (direct `delete()` idempotency test).
- `tests/Feature/Bulk/BulkDeleteRestoreTest.php` (replaced the prior already-soft-deleted expectation with no-op assertions for an instance and for an identifier).
- `docs/DEVELOPMENT_STATUS.md`

Commands executed and actual results:
- `php84 vendor/bin/pest` → 333 passed (877 assertions).
- `php84 vendor/bin/pint --test` → passed.
- `php84 vendor/bin/phpstan analyse --no-progress --memory-limit=1G` → `[OK] No errors` at level 6.
- `composer84 validate --strict --no-check-publish` → `./composer.json is valid`.

Behavior:
- `TermDeletionService::delete()` is now idempotent: an already trashed Term returns before `TermDeleting`/`TermDeleted` dispatch, does not re-stamp `deleted_at`, and does not touch assignments.
- `BulkOperationService::deleteMany()` inherits the no-op because it delegates each resolved Term (instance or freshly resolved trashed row) to `delete()`. No bulk code changed.
- Phase 04 policies (`restrict`, `promote`, `cascade`) and `forceDelete()` are unchanged; force deleting a trashed Term still works.
- Phase 08 semantics are preserved: a no-op emits no events; cascade batches still emit one `TermDeleted` per requested Term (a stale in-memory descendant is still processed, and the cascade bulk update scoped by `Term::query()` cannot re-stamp already trashed rows).
- Metadata, `restore()`, and query behavior are untouched.

### 2026-11-30 — Phase 10 Caching

Status: `COMPLETE`

Files created:
- `src/Support/TaxonomyCache.php`
- `tests/Feature/Cache/CacheReadTest.php`
- `tests/Feature/Cache/CacheInvalidationTest.php`
- `tests/Feature/Cache/CacheBulkAndClearingTest.php`

Files modified:
- `src/Services/TermHierarchyService.php` (cached the six hierarchy reads; after-commit invalidation in `move()` and changed `reorder()`)
- `src/Services/TermService.php` (invalidation on `create`/`update`)
- `src/Services/TermDeletionService.php` (invalidation on `delete`/`forceDelete`/`restore`; idempotent `delete()` still returns before any invalidation)
- `src/Services/TermLifecycleService.php` (invalidation on real status transitions)
- `src/Services/TermMetadataService.php` (invalidation on `set`/`remove`)
- `src/Services/TaxonomyManager.php`, `src/Facades/Taxonomy.php` (`clearTaxonomyCache`, `clearCache`)
- `tests/Pest.php` (`Feature/Cache` binding to `EventTestCase`; cache test helpers)
- `docs/PUBLIC_API.md`, `docs/DECISIONS.md` (D-092), `docs/DEVELOPMENT_STATUS.md`

Commands executed and actual results:
- `php84 vendor/bin/pest` → 362 passed (955 assertions).
- `php84 vendor/bin/pint --test` → passed.
- `php84 vendor/bin/phpstan analyse --no-progress --memory-limit=1G` → `[OK] No errors` at level 6.
- `composer84 validate --strict --no-check-publish` → `./composer.json is valid`.

Behavior:
- `TaxonomyCache` uses `Illuminate\Contracts\Cache\Factory` (application default store) and reads only `taxonomy.cache.enabled` / `taxonomy.cache.ttl`. No `cache.store`, tags, or Redis dependency was added.
- Only `roots`, `parentOf`, `childrenOf`, `ancestors`, `descendants`, and `breadcrumbs` are cached. `depth` derives from cached ancestors. Arbitrary queries, `find()`, and `findOrFail()` remain uncached.
- Data keys embed taxonomy, language, a global token, a taxonomy token, a taxonomy + language token, and a segment. Clearing rotates tokens instead of relying on store tags. Cached values are wrapped so a cached `null` parent is not treated as a miss.
- Invalidation is registered with `DB::afterCommit` before the corresponding post-operation event, so listeners observe fresh cached data and rollbacks do not rotate tokens. Bulk operations inherit invalidation through delegation; `BulkOperationService` was not modified.
- Hierarchy mutations invalidate the whole taxonomy + language scope, covering the old and new parent relationships. `move()` invalidates after every successful move; `reorder()` invalidates only when positions changed.
- No-op operations do not invalidate: deleting an already trashed Term, unchanged reorder, and unchanged publish/archive status.
- `Taxonomy::clearTaxonomyCache(string $taxonomy)` rotates one taxonomy token; `Taxonomy::clearCache()` rotates the global token.

Known limitations:
- Only SQLite and the array cache store were exercised locally; other engines and file/Redis/database stores remain Phase 11 verification.
- Arbitrary Eloquent queries, `find()`, `findOrFail()`, and direct model/database writes bypass the cache and its invalidation; use package services or the clearing APIs.
- A shared cache store is required for consistent cross-server invalidation; the default file store is per-server.
- Reads performed inside an open transaction may still see pre-commit cached values until the outer commit runs the invalidation callback.
- Cache store failures are not hidden; the configured default store must be operational when caching is enabled.
- Repository is not under Git, so no commit reference exists.

### 2026-12-01 — Phase 10 correction: bulk cache invalidation coverage

Status: `COMPLETE`

Files modified:
- `tests/Feature/Cache/CacheBulkAndClearingTest.php` (added focused regression tests for `createMany()`, `restoreMany()`, and `archiveMany()` cache invalidation).
- `docs/DEVELOPMENT_STATUS.md`

Commands executed and actual results:
- `php84 vendor/bin/pest` → 362 passed (955 assertions).
- `php84 vendor/bin/pint --test` → passed.
- `php84 vendor/bin/phpstan analyse --no-progress --memory-limit=1G` → `[OK] No errors` at level 6.
- `composer84 validate --strict --no-check-publish` → `./composer.json is valid`.

Behavior:
- Each new test warms the relevant hierarchy cache, runs the bulk operation, and asserts the next read reflects the new state, proving invalidation is inherited through delegation.
- `createMany()`: a warmed empty `roots()` result reflects the two newly created Terms.
- `restoreMany()`: a warmed empty `childrenOf()` result reflects the restored child.
- `archiveMany()`: a warmed `roots()` result reflects the transition from `Draft` to `Archived`.
- No production code was changed because no defect was revealed.

### 2026-12-01 — Phase 11 Database Compatibility and Quality

Status: `IN PROGRESS` — implementation and SQLite verification complete; server-engine CI not executed.

Files created:
- `.github/workflows/ci.yml`
- `tests/Feature/DatabasePortabilityTest.php`

Files modified:
- `tests/TestCase.php` (`DB_CONNECTION`-driven connection selection; in-memory SQLite remains the default)
- `tests/Feature/Cache/CacheReadTest.php` (replaced the SQLite-only `PRAGMA foreign_keys = OFF` test with a portable cached-`null` test)
- `docs/DATABASE.md`, `docs/DECISIONS.md` (D-093), `docs/DEVELOPMENT_STATUS.md`

Commands executed and actual results (SQLite only):
- `php84 vendor/bin/pest` → 364 passed (959 assertions).
- `php84 vendor/bin/pint --test` → passed.
- `php84 vendor/bin/phpstan analyse --no-progress --memory-limit=1G` → `[OK] No errors` at level 6.
- `composer84 validate --strict --no-check-publish` → `./composer.json is valid`.
- Workflow structure validated locally by parsing `.github/workflows/ci.yml` with a YAML parser: jobs `sqlite` and `database`; matrix images `mysql:8.4`, `mariadb:11.4`, `postgres:16`.

Behavior:
- `tests/TestCase.php` reads `DB_CONNECTION` and, for `mysql`/`mariadb`/`pgsql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`. Unset or `sqlite` keeps the original in-memory SQLite environment, so local behavior is unchanged.
- The cached-null test now uses an unsaved Term with a non-existent `parent_id`; after warming `parentOf()` (cached `null`) it inserts a matching row with `DB::table('terms')` and asserts the cached `null` is still returned. No SQLite-only SQL remains in the suite.
- `DatabasePortabilityTest` covers whole-number float metadata filtering and a driver-gated assertion that single-mode assignment emits `for update` SQL on server drivers and omits it on SQLite.
- CI: the `sqlite` job runs Pest, Pint, PHPStan, and Composer validation once; the `database` matrix runs Pest against MySQL 8.4, MariaDB 11.4, and PostgreSQL 16 service containers.

Verification status:
- SQLite — verified locally by the commands above.
- MySQL 8.4, MariaDB 11.4, PostgreSQL 16 — UNVERIFIED. This workspace is not a Git repository and has no remote, and no server engines or `pdo_mysql`/`pdo_pgsql` drivers are installed, so the workflow could not be executed. No compatibility claim is made for these engines.
- Real cross-process single-assignment contention is not automated and remains unverified.

Known limitations:
- Server-engine results depend on actually running `.github/workflows/ci.yml`; until then those engines stay unverified.
- Only the SQLite/array-cache combination was exercised locally; server cache stores remain unverified.
- PHPStan and Pint are run once (SQLite job) and are engine-independent.
- Repository is not under Git, so no commit reference exists.

### 2026-12-01 — Phase 11 CI failure corrections (D-094)

Status: `COMPLETE` — corrections implemented and verified by CI run `46719551322`.

Context: CI run `46704715503` on commit `ecf5154` (`SQLite (quality gates)` passed, `MariaDB 11.4` passed, `PostgreSQL 16` failed, `MySQL 8.4` failed).

Files modified:
- `tests/TestCase.php` (driver-conditional connection encoding).
- `tests/Feature/MetadataOperationsTest.php` (order-independent metadata object assertions with strict per-value checks).
- `tests/Feature/DatabasePortabilityTest.php` (portable structured metadata round-trip test).
- `docs/DATABASE.md`, `docs/DECISIONS.md` (D-094), `docs/DEVELOPMENT_STATUS.md`.

Commands executed and actual results (SQLite only):
- `php84 vendor/bin/pest` → 365 passed (974 assertions).
- `php84 vendor/bin/pint --test` → passed.
- `php84 vendor/bin/phpstan analyse --no-progress --memory-limit=1G` → `[OK] No errors` at level 6.
- `composer84 validate --strict --no-check-publish` → `./composer.json is valid`.

Root causes and corrections:
- PostgreSQL: `tests/TestCase.php` passed the MySQL `utf8mb4` charset to every server driver, and Laravel forwards `charset` into the PostgreSQL DSN as `client_encoding`, so all 364 tests failed to connect. The connection array now uses `utf8` for `pgsql` and keeps `utf8mb4` + `utf8mb4_unicode_ci` for `mysql`/`mariadb`. SQLite behavior is unchanged.
- MySQL: native `JSON` normalizes object member order, so two multi-key metadata assertions that used order-sensitive `toBe` failed. Assertions now compare recursively key-sorted structures with strict `===` on values and types, plus explicit `data_get()`/`getMeta()` checks per value; list order remains strict. Loose `toEqual`/`==` was rejected because it also accepts type changes (`true` vs `'true'`). No production code changed.

Verification status:
- SQLite — verified locally by the commands above.
- MariaDB 11.4 — verified by CI run `46704715503`.
- MySQL 8.4, PostgreSQL 16 — corrected but not yet verified; no compatibility claim is made until the new CI run passes both.
- Real cross-process single-assignment contention remains unverified.

Known limitations:
- Server-engine results depend on the re-run of `.github/workflows/ci.yml`.
- Additional engine-specific failures may surface once PostgreSQL can connect; they will be reported without speculative fixes.

### 2026-12-01 — Phase 11 PostgreSQL savepoint test correction

Status: `COMPLETE`

Files modified:
- `tests/Feature/AssignmentRulesTest.php`

Root cause: `it enforces pivot uniqueness at the database level` deliberately triggers a duplicate pivot insert. PostgreSQL marks the surrounding transaction aborted after that constraint violation, so the outer `RefreshDatabase` transaction failed during teardown with `SQLSTATE[25P02] current transaction is aborted`, even though the `QueryException` itself was thrown correctly. SQLite, MySQL, and MariaDB do not abort the enclosing transaction.

Correction: the deliberate duplicate INSERT now runs inside a nested `DB::transaction()` closure, which Laravel implements as a savepoint. The `QueryException` is captured and asserted with `toBeInstanceOf`, the savepoint rolls back, and a follow-up count assertion proves the outer transaction is still usable and the duplicate row was not persisted. The database-level unique constraint is still exercised; nothing is suppressed, disabled, or weakened.

Commands executed and actual results:
- `php84 vendor/bin/pest` → 365 passed (975 assertions).
- `php84 vendor/bin/pint --test` → passed.
- `php84 vendor/bin/phpstan analyse --no-progress --memory-limit=1G` → `[OK] No errors` at level 6.
- `composer84 validate --strict --no-check-publish` → `./composer.json is valid`.

CI verification: run `46719551322` on commit `905e0bf` — `SQLite (quality gates)`, `MySQL 8.4`, `MariaDB 11.4`, and `PostgreSQL 16` all succeeded.

Known limitations:
- Real cross-process single-assignment contention is still not automated and remains unverified.

### 2026-12-01 — Phase 12 Documentation and Release

Status: `COMPLETE` — documentation delivered and verified locally and by CI run `46722041048`.

Files created:
- `LICENSE`
- `docs/INSTALLATION.md`
- `docs/USAGE.md`
- `docs/EXAMPLES.md`
- `docs/RELEASE.md`

Files modified:
- `README.md` (rewritten as package introduction and documentation entry point)
- `docs/DATABASE.md` (removed the stale "unverified" portability note; the Phase 11 CI table remains authoritative)
- `docs/PUBLIC_API.md` (added the service-level operations clarification)
- `composer.json` (`homepage` and `support` added; no dependency or constraint change)
- `docs/DEVELOPMENT_STATUS.md`

Commands executed and actual results (SQLite only):
- `php84 vendor/bin/pest` → 365 passed (975 assertions).
- `php84 vendor/bin/pint --test` → passed.
- `php84 vendor/bin/phpstan analyse --no-progress --memory-limit=1G` → `[OK] No errors` at level 6.
- `composer84 validate --strict --no-check-publish` → `./composer.json is valid`.

Behavior:
- Installation documents the Git VCS repository method because the package is not on Packagist and has no tag.
- Usage documentation derives signatures from `src/` and distinguishes facade methods from service-level APIs (`TermService`, `TermHierarchyService`, `TermDeletionService`, `AssignmentService`).
- Examples are labeled illustrative and do not add dependencies or CMS assumptions.
- Release documentation is a checklist only: no Git tag was created and nothing was published to Packagist.
- Known limitations are disclosed in `docs/USAGE.md` and `docs/RELEASE.md`.

Verification status:
- SQLite — verified locally by the commands above.
- MySQL 8.4, MariaDB 11.4, PostgreSQL 16 — verified by CI run `46722041048`.
- Phase 12 added documentation and metadata only; no behavior changed.

### 2026-12-02 — Phase 13 Optional Media Integration

Status: `IN PROGRESS` — implementation and local verification complete. No commit, tag, push, or new repository was created, and the new `media` CI job had not run. Superseded by the 2026-12-03 merge entry.

Files created (all under `packages/laravel-taxonomy-spatie-media/`):
- `composer.json`, `phpunit.xml`, `pint.json`, `phpstan.neon.dist`
- `config/taxonomy-media.php`
- `src/TaxonomyMediaServiceProvider.php`
- `src/Models/TermMediaOwner.php`
- `src/Services/TermMediaService.php`
- `src/Support/MediaCollections.php`, `src/Support/TermDeletionMediaRegistry.php` (the registry was removed during the audit fixes below)
- `src/Exceptions/MediaOperationFailedException.php`, `src/Exceptions/InvalidFeaturedMediaException.php`
- `tests/TestCase.php`, `tests/Pest.php`
- `tests/Feature/MediaAttachmentTest.php`, `tests/Feature/FeaturedMediaTest.php`, `tests/Feature/MediaLifecycleTest.php`
- `README.md`, `docs/INSTALLATION.md`, `docs/USAGE.md`, `LICENSE`

Files modified:
- `.github/workflows/ci.yml` (added an isolated `media` job; the existing `sqlite` and `database` jobs are unchanged)
- `.gitignore` (ignores the integration's `vendor/`, `composer.lock`, and `.phpunit.cache/`)
- `README.md` (feature bullet, optional integration section, documentation link, limitations)
- `docs/DECISIONS.md` (D-096–D-101)
- `docs/DEVELOPMENT_STATUS.md`

Commands executed and actual results:
- Integration `php84 vendor/bin/pest` → 25 passed, 1 skipped (68 assertions).
- Integration `php84 vendor/bin/pint --test` → passed.
- Integration `php84 vendor/bin/phpstan analyse --no-progress --memory-limit=1G` → `[OK] No errors` at level 6.
- Integration `composer84 validate --no-check-publish` → valid with one expected warning: the core path dependency uses `*@dev`.
- Root `php84 vendor/bin/pest` → 365 passed (975 assertions).
- Root `php84 vendor/bin/pint --test` → passed.
- Root `php84 vendor/bin/phpstan analyse --no-progress --memory-limit=1G` → `[OK] No errors` at level 6.
- Root `composer84 validate --strict --no-check-publish` → `./composer.json is valid`.
- `.github/workflows/ci.yml` parsed with a YAML parser → jobs `sqlite`, `media`, `database`; the media job has seven steps.

Behavior:
- Media attaches through the `TermMediaOwner` adapter, whose FQCN is the stored `model_type`. Overriding the morph class to `Term::class` was verified to fail because Spatie calls `HasMedia` methods on `$media->model`; core `Term` does not implement them.
- `images` and `attachments` collections use configurable disks and MIME allowlists. A featured image is a `custom_properties['featured']` marker on an existing `images` row; no row or file is duplicated.
- `setFeaturedImage()` and `clearFeaturedImage()` run in a transaction and call `lockForUpdate()` on the Term row. SQLite omits the clause, so the SQL-level test is skipped there.
- A failed add tags the attempt with an internal custom property and deletes only that row before throwing `MediaOperationFailedException`; media added concurrently is never removed, and the original exception is preserved if compensation fails.
- Force deletion through `TermDeletionService` purges media whose Term no longer exists after the delete commits. This keeps promoted or moved-out children and sweeps children the cascade actually deleted; a child created concurrently after the subtree is computed still exists, so its media is kept. Soft deletes retain media. Direct Eloquent force deletes do not fire the package listener; their media is swept by the next service force delete or an explicit purge.
- `TermMediaOwner` is read-only: `save()`, `update()`, `delete()`, `forceDelete()`, and query-builder `delete()`/`update()`/`insert()` throw `LogicException`. Media rows use the adapter FQCN by default; `taxonomy-media.morph_alias` optionally stores a short morph type, and an unregistered alias falls back to the FQCN.
- The default image MIME allowlist excludes `image/svg+xml`.
- Spatie Media Library does not run its migration automatically; installation requires publishing `medialibrary-migrations` and migrating.

Verification status:
- Integration SQLite — verified locally by the commands above.
- Core SQLite — verified locally by the commands above.
- MySQL 8.4, MariaDB 11.4, PostgreSQL 16 — not exercised for the integration. The `media` CI job is SQLite-only, so the `FOR UPDATE` assertion remains unexecuted. Superseded by the audit-fixes entry below.
- At that time the existing core CI jobs were not re-run because the change was uncommitted; their definitions were unchanged.

Known limitations:
- Local dependency installation used `--ignore-platform-req=ext-exif` because `ext-exif` is absent in this workspace; the new CI job installs `ext-exif` and `ext-fileinfo`. Local green does not prove platform compatibility.
- Exactly-one-featured is enforced by the service, not by a database constraint; concurrent featured changes rely on the Term row lock on server engines.
- No image conversions, responsive images, deduplication, authorization, or upload endpoints are provided.
- Installation uses a Composer path repository because the integration is not published and has no standalone repository.

### 2026-12-02 — Phase 13 Audit Fixes

Status: `IN PROGRESS` — release-readiness audit fixes implemented and locally verified on SQLite. No commit, tag, push, or new repository was created. The server-engine `media-database` jobs had not run yet. Superseded by the 2026-12-03 merge entry.

Files changed:
- `packages/laravel-taxonomy-spatie-media/src/Services/TermMediaService.php` — per-attempt compensation token, transaction plus Term row lock for adds, original-exception preservation, `purgeOrphanedMedia()`, transactional purges, soft-delete-aware media queries, morph-class handling, `TermNotFoundException` consistency.
- `packages/laravel-taxonomy-spatie-media/src/Models/TermMediaOwner.php` — read-only adapter guards, `TermNotFoundException` lookup, morph alias/FQCN fallback.
- `packages/laravel-taxonomy-spatie-media/src/TaxonomyMediaServiceProvider.php` — removed snapshot registry and `TermDeleting` listener; `TermDeleted` now sweeps orphaned media; optional morph alias registration.
- `packages/laravel-taxonomy-spatie-media/src/Support/TermDeletionMediaRegistry.php` — removed.
- `packages/laravel-taxonomy-spatie-media/config/taxonomy-media.php` — added `morph_alias`; removed `image/svg+xml` from the default allowlist.
- `packages/laravel-taxonomy-spatie-media/tests/TestCase.php` — honors `DB_CONNECTION` and server connection settings; cleans media source files; resets the morph map.
- `packages/laravel-taxonomy-spatie-media/tests/Feature/*` — added concurrency, exception-preservation, row-lock, soft-delete, morph-map, adapter-safety, moved-out child, late-child, and orphan-sweep regressions; replaced the `/proc` failure fixture.
- `packages/laravel-taxonomy-spatie-media/composer.json` — bounded core constraint `^1.0@dev || dev-main`.
- `packages/laravel-taxonomy-spatie-media/README.md`, `docs/INSTALLATION.md`, `docs/USAGE.md` — corrected compensation, cleanup, locking, morph-map, SVG, and server-test claims.
- `.github/workflows/ci.yml` — strict Composer validation in the `media` job; added `media-database` matrix for MySQL 8.4, MariaDB 11.4, and PostgreSQL 16.
- `README.md`, `docs/DECISIONS.md`, `docs/DEVELOPMENT_STATUS.md` — synchronized with the fixed behavior.

Commands executed and actual results:
- Integration `php84 vendor/bin/pest` → 36 passed, 3 skipped (93 assertions). The skipped tests are the two `FOR UPDATE` assertions and the concurrent-add regression, which require a server engine.
- Integration `php84 vendor/bin/pint --test` → passed.
- Integration `php84 vendor/bin/phpstan analyse --no-progress --memory-limit=1G` → `[OK] No errors` at level 6.
- Integration `composer84 validate --strict --no-check-publish` → `./composer.json is valid`.
- `.github/workflows/ci.yml` parsed with a YAML parser → jobs `sqlite`, `media`, `media-database`, `database`; the `media-database` matrix has three engines.

Behavior changes:
- Compensation deletes only the row tagged with the failed attempt's token; concurrent media is untouched, and a cleanup failure no longer hides the original add exception.
- Adds lock the Term row, so an add cannot commit media for a Term that a concurrent force delete removed.
- Cleanup is computed from committed state after deletion: moved-out children keep media, children the cascade actually deletes are swept, concurrently created survivors keep media, and stale snapshots cannot purge survivors.
- The adapter cannot mutate or delete Term rows.
- `enforceMorphMap()` without the adapter no longer breaks media operations; an optional alias is supported.
- Soft-deleted Terms reject adds and featured-image writes; media can still be read and deleted.
- The default image allowlist no longer accepts SVG.

Verification status:
- SQLite — verified locally by the commands above.
- MySQL 8.4, MariaDB 11.4, PostgreSQL 16 — the harness honors `DB_CONNECTION` and CI defines `media-database` jobs, but those jobs had not run at that point.
- Local `ext-exif` is still absent; local installs remain development-only.

Known limitations:
- Exactly-one-featured is a service guarantee, not a database constraint. An outer `REPEATABLE READ` transaction can weaken the Term-row-lock guarantee, and PostgreSQL may raise a serialization failure that the caller should retry.
- Direct Eloquent force deletes do not run cleanup immediately; orphaned media is swept by a later service force delete or an explicit purge.
- No image conversions, responsive images, deduplication, authorization, or upload endpoints are provided.
- Installation uses a Composer path repository because the integration is not published and has no standalone repository.

### 2026-12-02 — Phase 13 Release-Readiness Audit Fixes (Round 2)

Status: `IN PROGRESS` — the independent read-only audit found release-blocking defects; fixes are implemented and locally verified on SQLite. No commit, tag, push, or new repository was created. The `media` and `media-database` CI jobs had not run. Superseded by the 2026-12-03 merge entry.

Files changed:
- `packages/laravel-taxonomy-spatie-media/src/Models/TermMediaOwner.php` — `delete()` throws before Eloquent fires `deleting`, so Spatie cannot delete media first; `newEloquentBuilder()` returns the read-only builder.
- `packages/laravel-taxonomy-spatie-media/src/Models/ReadOnlyTermBuilder.php` — new builder that rejects `delete()`, `update()`, `insert()`, `insertGetId()`, `insertOrIgnore()`, `insertUsing()`, `upsert()`, `increment()`, and `decrement()`.
- `packages/laravel-taxonomy-spatie-media/src/Services/TermMediaService.php` — `purgeOrphanedMedia()` reads Term ids without global scopes, builds an id lookup, and chunks media; `lockTerm()` is scope-consistent; morph classes include registered adapter aliases and `legacy_morph_aliases`; purge failure logs the deleted count.
- `packages/laravel-taxonomy-spatie-media/src/TaxonomyMediaServiceProvider.php` — does not overwrite an application morph alias mapped to another class; logs a warning instead.
- `packages/laravel-taxonomy-spatie-media/config/taxonomy-media.php` — added `legacy_morph_aliases`.
- `packages/laravel-taxonomy-spatie-media/tests/TestCase.php` — resets `Relation::requireMorphMap()` between tests.
- `packages/laravel-taxonomy-spatie-media/tests/Feature/AdapterSafetyTest.php` — instance delete/forceDelete preserve media; query-builder and static insert mutations throw.
- `packages/laravel-taxonomy-spatie-media/tests/Feature/MediaLifecycleTest.php` — purge keeps media for a live Term hidden by a global scope, for a soft-deleted Term, and for other morph types; double purge is idempotent.
- `packages/laravel-taxonomy-spatie-media/tests/Feature/MorphMapTest.php` — alias collision is not overwritten; legacy-alias media is purged.
- `packages/laravel-taxonomy-spatie-media/README.md`, `docs/USAGE.md`, `docs/INSTALLATION.md` — corrected late-child, adapter-delete, query-builder, outer-transaction, partial-purge, morph-collision, and legacy-alias claims.
- `docs/DECISIONS.md` (D-099, D-100, D-102), `docs/DEVELOPMENT_STATUS.md` — synchronized with the fixes.

Commands executed and actual results:
- Integration `php84 vendor/bin/pest` → 47 passed, 3 skipped (123 assertions).
- Integration `php84 vendor/bin/pint --test` → passed.
- Integration `php84 vendor/bin/phpstan analyse --no-progress --memory-limit=1G` → `[OK] No errors` at level 6.

Behavior changes:
- A rejected adapter `delete()`/`forceDelete()` no longer destroys the Term's media rows or files.
- Query-builder writes through `TermMediaOwner` now throw instead of mutating or orphaning media.
- Orphan purges cannot delete media of a live Term hidden by an application global scope, a soft-deleted Term, or a different morph type.
- A morph alias owned by the application is preserved.
- Previous aliases in `legacy_morph_aliases` remain readable, deletable, and purgeable.

Verification status:
- SQLite — verified locally by the commands above.
- MySQL 8.4, MariaDB 11.4, PostgreSQL 16 — `media-database` jobs were defined but had not run at that point; the three skipped tests remained unverified on server engines until the 2026-12-03 merge run.
- Local `ext-exif` is still absent; local installs remain development-only.

Known limitations:
- `images()`, `featuredImage()`, `setFeaturedImage()`, `deleteMedia()`, `clearFeaturedImage()`, and purge methods use the current morph type plus aliases listed in `legacy_morph_aliases`; a row stored under an unlisted old alias is invisible to the service.
- A purge that fails part way cannot restore files removed for earlier rows even though its database deletes roll back.
- Cleanup runs from `TermDeleted`, before an enclosing transaction commits; do not wrap `TermDeletionService::forceDelete()` in an outer transaction.
- Exactly-one-featured remains a service guarantee; an outer `REPEATABLE READ` transaction can weaken the row-lock guarantee.

### 2026-12-03 — Phase 13 Merged and CI-Verified

Status: `COMPLETE` — the optional media integration is merged to `main` and verified by post-merge CI. No Git tag, GitHub Release, Packagist publication, media repository split, or visibility change was performed.

Merge:
- PR #1 — "Add Phase 13 optional media integration" — merged 2026-12-03T07:14:00Z.
- Merge commit: `a2bc33b6fd7d662515229f991b15621a8f847a7e`.
- Included Phase 13 commit: `7a8feec82fef60bbdbdceaf3e80e303a485aa784`.
- 28 files changed: the optional package under `packages/laravel-taxonomy-spatie-media/`, root documentation, `.gitignore`, and the `media`/`media-database` CI jobs.

Post-merge CI ([run `47056251631`](https://github.com/sohrabazinfar/laravel-taxonomy/actions/runs/47056251631), `push` to `main`, commit `a2bc33b6fd7d662515229f991b15621a8f847a7e`) — all 8 jobs passed:

| Job | Result |
|---|---|
| Core SQLite (quality gates) | 365 passed (975 assertions); Pint, PHPStan level 6, Composer strict valid |
| Core MySQL 8.4 | 365 passed (975 assertions) |
| Core MariaDB 11.4 | 365 passed (975 assertions) |
| Core PostgreSQL 16 | 365 passed (975 assertions) |
| Media SQLite | 47 passed, 3 expected skips (123 assertions) |
| Media MySQL 8.4 | 50 passed, 0 skipped (129 assertions) |
| Media MariaDB 11.4 | 50 passed, 0 skipped (129 assertions) |
| Media PostgreSQL 16 | 50 passed, 0 skipped (129 assertions) |

The three server-engine media tests — featured-image Term row locking, media-add Term row locking, and concurrent-add compensation safety — executed and passed on MySQL 8.4, MariaDB 11.4, and PostgreSQL 16. The three SQLite skips are the engine-gated `FOR UPDATE` and shared-connection tests.

Verification source:
- Results above come from the GitHub Actions run; tests were not re-run locally for this status update.
- Release and distribution status is tracked in `docs/RELEASE.md`.

Pending release and distribution work (not started):
- The repository is private, so Packagist cannot crawl it.
- The media package lives in a subdirectory of the core repository and has no standalone repository.
- The media `composer.json` still uses a path repository and the development core constraint `^1.0@dev || dev-main`.
- No version tags, GitHub Releases, or Packagist submissions exist for either package.
