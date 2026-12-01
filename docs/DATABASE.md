# Database Design Requirements

## Supported engines
MySQL, MariaDB, PostgreSQL, and SQLite are official targets.

## Core entities
1. `terms`: package-owned Term records.
2. A polymorphic pivot table for Term-to-model assignments.

Taxonomy Types are configuration-defined and must not have a database table.

## Terms table requirements
Fields:
- `id`
- `taxonomy` string
- `language` string
- `parent_id` nullable self-reference
- `name`
- `slug`
- `description` nullable
- `meta` nullable JSON-compatible column
- `status`
- `position`
- `published_at` nullable
- `archived_at` nullable
- `created_at`, `updated_at`
- `deleted_at` nullable

## Indexing and constraints
Design indexes for common filters:
- taxonomy + language
- taxonomy + language + status
- taxonomy + language + parent
- taxonomy + language + slug
- taxonomy + language + name when practical
- parent lookup
- polymorphic pivot lookup in both directions

Uniqueness is configurable independently for name and slug and scoped globally to taxonomy + language. Because soft-deleted rows, case sensitivity, and partial indexes differ across engines, do not assume one database-specific index strategy is portable. Propose and test a portable strategy during the relevant implementation phase. Do not silently weaken uniqueness guarantees.

### Implemented uniqueness strategy (Phase 03)
Name and slug uniqueness use two nullable, fixed-length key columns on `terms`:

- `name_key` `char(64)` — unique index
- `slug_key` `char(64)` — unique index

Key value is `sha256(lower(trim(taxonomy)) + "\0" + lower(trim(language)) + "\0" + lower(trim(value)))`, computed in PHP with `mb_strtolower(..., 'UTF-8')`. Case folding and trimming therefore happen in PHP, so engine collation and case-sensitivity differences cannot affect collisions. The stored `name` and `slug` values are never rewritten for key calculation.

Semantics:
- A key is written only when the corresponding uniqueness rule is enabled for the taxonomy; otherwise it is `NULL`. All four engines treat `NULL` values as distinct in unique indexes, so a disabled dimension stays unconstrained while an enabled dimension gets a real database guarantee.
- Uniqueness checks include soft-deleted rows (`withTrashed`). A trashed Term therefore keeps reserving its name/slug until force-deleted.
- Manual duplicate slugs raise `DuplicateSlugException`; duplicate names under enabled name uniqueness raise `DuplicateNameException`. Generated slug collisions are resolved by deterministic numeric suffixes (`news`, `news-2`, `news-3`) instead of throwing.
- Enabling a uniqueness rule after rows already exist does not retroactively constrain those rows until they are saved, because configuration changes never mutate stored Terms.

Limitations: the keys are opaque hashes (intentional, for portability), and they must be maintained by the package service. Concurrent inserts that bypass application checks surface as a database unique-constraint error rather than being retried.

## Hierarchy
Use adjacency list (`parent_id`). Do not require recursive CTE support. Avoid database-specific hierarchy extensions.

### Implemented hierarchy behavior (Phase 04)
- `parent_id` is a nullable self-referencing foreign key with `restrictOnDelete`, so permanent deletion must remove descendants before ancestors on every engine.
- Ancestors, descendants, breadcrumbs, and depth are computed with iterative PHP traversal over portable queries (`where`, `whereIn`, `whereNull`, `orderBy`). No recursive CTEs, window functions, nested sets, or closure tables are used.
- Descendant traversal is depth-first pre-order with siblings ordered by `position` then `id`. Depth is `0` for roots.
- Ordering is scoped to taxonomy + language + parent, and roots are ordered by the same rules. Positions are normalized to `0..n-1` after moves and reorders.
- Soft-deleted rows are handled as follows:
  - the `parent` relation resolves soft-deleted parents;
  - `children`, `descendants`, and `roots` exclude soft-deleted rows;
  - internal deletion traversal includes soft-deleted descendants;
  - `restore` restores only the targeted Term.
- Deletion policies read `deletion.children`:
  - `restrict` blocks deletion while any child row references the Term, including soft-deleted children;
  - `cascade` soft-deletes active Terms in the subtree and permanently deletes the full subtree (including soft-deleted descendants) on force delete;
  - `promote` reparents all direct children, including soft-deleted ones, to the deleted Term's parent.
- Pivot rows (`termables`) for every affected Term are removed on soft and force delete.
- `move`, `reorder`, `promote`, cascade, and force cascade run inside database transactions.

Portability note: only SQLite has been executed locally. MySQL, MariaDB, and PostgreSQL are exercised by the GitHub Actions matrix (`.github/workflows/ci.yml`), but they are **unverified** until that workflow actually runs and passes. No compatibility claim is made without that evidence.

## Pivot
Use a polymorphic many-to-many pivot with appropriate morph columns and a uniqueness constraint preventing duplicate assignment of the same Term to the same model. The exact table and column names should follow Laravel conventions and be documented.

### Implemented pivot naming (Phase 02)
- Table: `termables`
- Columns: `term_id`, `termable_type`, `termable_id`
- Index: (`termable_type`, `termable_id`)
- Unique constraint: (`term_id`, `termable_type`, `termable_id`)

The morph columns use Laravel's conventional integer-based polymorphic key structure (`morphs`). Models whose primary key is not an integer are therefore not supported by this pivot shape. Generalising the key type would require a schema change and is outside the approved scope.

### Implemented assignment behavior (Phase 05)
- The unique constraint `(term_id, termable_type, termable_id)` is the database-level guarantee against duplicate assignments; package operations also pre-check and treat a genuine unique violation as an idempotent `false`.
- Assignment mode comes from `taxonomy.taxonomies.*.assignment` (`single` or `multiple`). Single mode permits at most one Term from a taxonomy per model regardless of language; it locks the model row with `lockForUpdate()` inside the transaction. SQLite ignores that lock. Lock SQL generation on the server drivers is asserted by a driver-gated test; real cross-process contention remains unverified (see Phase 11).
- Model allowlists come from `taxonomy.taxonomies.*.models`. Empty or omitted means every model implementing `HasTaxonomiesContract` is allowed.
- Soft-deleted Terms cannot be attached and are excluded from reads. Deleting a Term removes its pivot rows; assigned models are never deleted.
- There is no foreign key from the pivot to `termable_id`, because polymorphic targets are arbitrary model tables. Deleting an assigned model directly can leave stale pivot rows for the application to clean up.
- `syncTerms()` and `syncTermsOf()` validate the complete target set before writing, then add/remove pivot rows for the affected taxonomies inside one transaction.

### Single-assignment concurrency guarantees (Phase 05 hardening)
- A single-mode write requires a persisted target model with a non-null primary key. The model row is locked with `SELECT ... FOR UPDATE` (`lockForUpdate()`) inside the same transaction, before the existing-assignment check and before the pivot insert. Synchronization follows the same order.
- If the model cannot be locked — unsaved, missing, or excluded by a global scope — the operation aborts with `AssignmentNotAllowedException` before any pivot row is written. A single-mode write never continues without an acquired lock.
- The guarantee assumes PostgreSQL `READ COMMITTED` isolation, which is the PostgreSQL default. PostgreSQL `REPEATABLE READ` is **not** guaranteed safe with the current parent-row locking strategy: the transaction snapshot is taken by the locking read, a concurrent pivot insert does not modify the locked model row, and the later existing-assignment check therefore reads a stale snapshot, allowing a second Term in a single-mode taxonomy.
- MySQL and MariaDB `REPEATABLE READ` (their default) remain safe: their locking read is a current read and the consistent snapshot is created by the later plain select, after the competing transaction commits.
- SQLite ignores `lockForUpdate()`. Its single-writer locking still preserves the invariant, but concurrent contention may surface as a busy/locked database error rather than the domain exception.

### Deletion and restore path (Phase 05 hardening)
- Term deletion must go through `TermDeletionService` (`delete()` / `forceDelete()`). That service applies the configured child-deletion policy and removes pivot rows for every affected Term.
- Direct Eloquent `$term->delete()` is not an assignment-aware deletion operation: it leaves pivot rows in place, so the trashed Term keeps its assignments. Because reads exclude trashed Terms, a second single-mode assignment can then be created, and restoring the first Term would leave two assignments.
- Direct Eloquent `$term->forceDelete()` cascades pivot rows through the pivot foreign key, but it bypasses child-deletion policies.
- `TermDeletionService::restore()` restores only the targeted Term. Assignments removed by the deletion service are not recreated, so a restored Term starts with no assignments.

## JSON metadata
Use a portable JSON-compatible representation. Query behavior must be tested on all four engines. If native JSON querying differs, isolate engine-specific SQL behind a small implementation and provide a tested fallback.

### Implemented metadata behavior (Phase 07)
- Metadata is stored in the existing nullable `meta` JSON column; no schema change was required.
- Metadata operations use flat top-level keys. `TermMetadataService` validates values recursively as JSON compatible (`null`, `bool`, `int`, finite `float`, `string`, arrays of those) and rejects objects, resources, `NAN`, and `INF`.
- `set`/`remove` lock the Term row with `lockForUpdate()` inside a transaction, re-read `meta`, mutate, and save, so concurrent writers cannot lose each other's keys.
- Filtering uses Laravel's JSON-path grammar: `where(column.'->'.key, value)`, which compiles to `json_extract` on SQLite and the native JSON operators on MySQL/MariaDB/PostgreSQL.
- Float comparisons need one isolated engine branch. SQLite stores `json_extract` results as `REAL`, and PDO binds floats as strings, so `REAL = TEXT` never matches. On SQLite the builder compares `CAST(json_extract(...) AS REAL) = CAST(? AS REAL)` with the value bound as a parameter; every other engine uses the normal bound comparison. No user value is interpolated into SQL.
- `null` filters use `whereNull` on the JSON path, which matches both an explicit JSON `null` and a missing key.
- Booleans and arrays are rejected as filter values because their JSON comparison differs across engines; this avoids silently wrong results.
- Portability note: the SQLite, MySQL, MariaDB, and PostgreSQL branches are all exercised by the CI matrix. CI run `46720025075` passed on all four engines; see [Cross-engine testing and CI](#cross-engine-testing-and-ci-phase-11).
- JSON object member order is not guaranteed. MySQL stores `json` columns as native `JSON` and normalizes object key order on write, while SQLite, MariaDB, and PostgreSQL `json` preserve insertion order. Package metadata logic is key-based and never depends on member order, so metadata assertions compare objects structurally (recursively sorted keys with strict `===` on every value and type) and keep list order strict. Order-insensitive loose equality is not used because it would also accept type changes such as `true` versus `'true'`.

## Migrations
Migrations must be reversible where feasible and compatible with all supported engines. Do not use unsupported column/index features without a fallback.

## Cross-engine testing and CI (Phase 11)

The Pest suite selects its database from environment variables:

- `DB_CONNECTION` — `sqlite` (default), `mysql`, `mariadb`, or `pgsql`.
- `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` — used for server engines.

Test connection encoding is selected by driver: `mysql` and `mariadb` use `charset` `utf8mb4` with `collation` `utf8mb4_unicode_ci`, while `pgsql` uses `charset` `utf8` and no MySQL collation. Laravel forwards the `charset` value into the PostgreSQL DSN as `client_encoding`, so the MySQL charset must never be reused for PostgreSQL; doing so fails every connection with `invalid value for parameter "client_encoding": "utf8mb4"`. SQLite keeps its separate in-memory configuration unchanged.

With no variables set, the suite keeps the in-memory SQLite defaults used by every earlier phase. `Feature/Events`, `Feature/Bulk`, and `Feature/Cache` use `EventTestCase`, which intentionally runs without a wrapping test transaction so after-commit events and real rollbacks are observable on server engines as well.

`.github/workflows/ci.yml` defines:

- A `sqlite` job that runs the Pest suite, Pint, PHPStan level 6, and `composer validate` (quality gates run once).
- A `database` matrix that runs the Pest suite against MySQL 8.4, MariaDB 11.4, and PostgreSQL 16 service containers.

Verification status:

| Engine | How exercised | Status |
|---|---|---|
| SQLite | Locally via the default in-memory configuration, and the CI `sqlite` quality job | Verified locally and by CI runs `46704715503` and `46719551322` |
| MySQL 8.4 | CI `database` matrix | Verified by CI run `46719551322` (365 tests passed) |
| MariaDB 11.4 | CI `database` matrix | Passed CI run `46704715503` |
| PostgreSQL 16 | CI `database` matrix | Verified by CI run `46719551322` (365 tests passed) |

### CI failure investigation and corrections (2026-12-01)

Run `46704715503` on commit `ecf5154` produced:

- `SQLite (quality gates)` — passed.
- `MariaDB 11.4` — passed.
- `PostgreSQL 16` — failed: all 364 tests aborted before assertions with `SQLSTATE[08006] ... invalid value for parameter "client_encoding": "utf8mb4"`. The test harness passed the MySQL charset to the PostgreSQL DSN. Corrected in `tests/TestCase.php` by selecting encoding per driver.
- `MySQL 8.4` — failed: 2 of 364 tests failed in `MetadataOperationsTest` because MySQL native `JSON` normalized object key order. Corrected by comparing metadata objects with recursively sorted keys and strict value checks; list order stays strict.

Both corrections are confined to the test harness and test assertions. No `src/`, migration, configuration, or dependency change was required. Run `46718328985` then passed MySQL 8.4 and MariaDB 11.4 but failed one PostgreSQL test, because a deliberate duplicate pivot insert aborted the enclosing `RefreshDatabase` transaction. That test now performs the failing insert inside a nested `DB::transaction()` savepoint, asserts the `QueryException`, and confirms the outer transaction is still usable. Run `46719551322` on commit `905e0bf` passed all four jobs.

`tests/Feature/DatabasePortabilityTest.php` adds engine-agnostic coverage: whole-number float metadata filtering, a structured metadata round-trip (multiple keys, nested objects, nested arrays, strict per-value/type checks, and order-independent object comparison) that runs unchanged on all four engines, and a driver-gated assertion that `lockForUpdate()` SQL is emitted for single-mode assignment on server drivers and omitted on SQLite. Real cross-process single-assignment contention is not automated in this phase and remains unverified.
