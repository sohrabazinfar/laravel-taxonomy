# Product Specification — Laravel Taxonomy

## 1. Product purpose
A standalone Laravel package for defining Taxonomy Types through configuration and managing database-backed Terms. It must work in arbitrary Laravel applications and must not assume a CMS or any particular content model.

## 2. Platform
- PHP 8.4+
- Laravel 13+
- Pest
- PHPStan or Larastan
- Laravel Pint
- Official database targets: MySQL, MariaDB, PostgreSQL, SQLite

## 3. Taxonomy Type definitions
- Taxonomy Types are declared only in `config/taxonomy.php`.
- Taxonomy Types are not stored in the database.
- Runtime registration such as `Taxonomy::register()` is out of scope.
- Validate configuration during application boot.
- Duplicate identifiers and invalid configuration must produce clear exceptions.
- Config changes must never automatically delete or mutate existing Terms.
- Each Taxonomy Type may configure its capabilities independently.

## 4. Terms and languages
- Terms are stored in the database.
- Each Term belongs to exactly one configured Taxonomy Type and one language.
- Each language has a fully independent Term collection and hierarchy.
- No translation group, shared translation identifier, or cross-language parent relationship exists.
- Global languages and a default language are configured centrally.
- A Taxonomy Type may inherit global languages or restrict its allowed languages.
- A wildcard may represent all globally configured languages.
- If no language is supplied, use the configured default language.
- An explicitly supplied but disallowed language must raise a clear exception; do not silently fall back.

## 5. Term fields and capabilities
The Term model supports:
- `id`
- `taxonomy`
- `language`
- `parent_id` (nullable)
- `name`
- `slug`
- `description` (nullable)
- `meta` (nullable JSON-compatible structure)
- `status`
- `position`
- `published_at` (nullable)
- `archived_at` (nullable)
- timestamps
- `deleted_at` for SoftDeletes

`name` and `slug` are required. `description` is optional. Use suitable column types, constraints, and indexes compatible with all supported databases.

## 6. Hierarchy
- Hierarchy is enabled per Taxonomy Type.
- Use a single-parent adjacency-list tree (`parent_id`).
- A Term has zero or one parent; a parent can have many children.
- Multiple roots are allowed.
- Cycles are forbidden.
- Moving Terms between parents is supported.
- Support children, parent, ancestors, descendants, roots, breadcrumbs, depth, parent changes, and reordering.
- Flat Taxonomies must not permit hierarchy operations.
- Ordering is scoped to the same Taxonomy Type, language, and parent (including roots).
- Validate parent existence, taxonomy/language compatibility, hierarchy capability, and cycle prevention.

## 7. Eloquent assignments
- Use polymorphic many-to-many relationships.
- A model can have multiple Terms; a Term can be assigned to multiple models.
- Per Taxonomy Type, `assignment` is either `single` or `multiple`.
- `single` means one model can have at most one Term from that Taxonomy Type.
- Enforce assignment rules in package operations, not merely in UI.
- Per-Taxonomy model restrictions are configurable. If omitted or empty, all eligible Eloquent models are allowed.
- Provide a public contract and `HasTaxonomies` trait.
- The trait and central API must share internal services and domain logic.

## 8. Term status and deletion
Statuses:
- `draft`
- `published`
- `archived`

Support publication and archive timestamps and status filtering. Term status is independent of the assigned model's status.

SoftDeletes are independent of archival. Support soft delete, restore, force delete, only-trashed, and with-trashed queries.

Child deletion policy per Taxonomy Type:
- `restrict` (default): prevent deleting a Term while children exist.
- `cascade`: delete the Term and all descendants.
- `promote`: move children to the deleted Term's parent before deleting it.

Deleting an assigned Term detaches its assignments; assigned Eloquent models must never be deleted.

Cascade semantics:
- `delete()` soft-deletes the Term and all descendants.
- `forceDelete()` permanently deletes the Term and all descendants.
- `restore()` restores only the explicitly targeted Term; descendants are not automatically restored.
- Assignments of deleted Terms are removed.
- Multi-step deletion must be transactional.

## 9. Slugs and uniqueness
- Generate a slug from the name when no slug is supplied and automatic generation is enabled.
- Slugs preserve native Unicode letters and digits (Persian, Arabic, Hebrew, Cyrillic, Latin, and other scripts), apply NFC normalization, lowercase scripts that support case, and use `-` as the separator without ASCII transliteration.
- Whitespace, punctuation, diacritics, and zero-width characters are handled safely; combining marks meaningful to other scripts are preserved, and native digits are retained.
- Manual slug entry and editing are supported with the same Unicode normalization and validation rules.
- Automatic slug generation can be disabled per Taxonomy Type.
- Name and slug uniqueness are independently configurable.
- Uniqueness scope is global within one Taxonomy Type and language, not sibling-scoped.
- The same name/slug may exist in another language.
- If automatic slug generation encounters a collision, append a numeric suffix (`news`, `news-2`, `news-3`).
- A manually supplied duplicate slug raises `DuplicateSlugException`.
- A duplicate name under enabled name uniqueness raises `DuplicateNameException`.
- Enforce uniqueness safely at application and database levels where portable. Account for collation and case-sensitivity differences.
- Renaming a Term does not regenerate its stored slug; existing stored slugs are never rewritten automatically.
- Slugs fit within the 255-character database column: generated slugs and duplicate suffixes are safely bounded, manual longer slugs fail validation, and uniqueness uses a hashed key independent of database collation.

## 10. Metadata
- Terms support arbitrary JSON-compatible metadata.
- No Custom Fields system, field registry, or metadata schema engine.
- Provide set, get, remove, and get-all operations.
- Provide metadata filtering in the Term query API.
- Metadata querying must work across all four supported database engines; isolate engine-specific differences and provide safe portable behavior.

## 11. Query API
Provide a readable, IDE-friendly API integrated with Eloquent. It must support taxonomy, language, name/slug search, status, parent, roots, children, ancestors, descendants, ordering, pagination, and metadata filters.

## 12. Events
Lifecycle events include:
- TermCreating / TermCreated
- TermUpdating / TermUpdated
- TermDeleting / TermDeleted
- TermAttached / TermDetached
- ParentChanged
- StatusChanged
- Reordered

Pre-operation events must allow veto. Post-operation events must represent successfully completed operations. Use Laravel-compatible after-commit behavior where appropriate. Application listeners live in consuming applications. Bulk event semantics must be documented. No application-specific listeners belong in core.

## 13. Bulk operations
Support:
- `createMany`
- `updateMany`
- `deleteMany`
- `restoreMany`
- `publishMany`
- `archiveMany`
- `attachMany`
- `detachMany`
- `reorder`

Bulk operations must honor validation, domain constraints, events, and cache invalidation. Support atomic execution when requested. Document failure behavior.

## 14. Transactions
Use Laravel database transactions for important multi-step operations, including hierarchy changes, cascade deletion, and requested atomic bulk operations. Preserve nested transaction compatibility. Do not swallow database exceptions. Dispatch after-commit events only after successful commit.

Filesystem operations are not part of database transactions; media integration defines failure/compensation behavior separately.

## 15. Cache
- Use Laravel cache contracts.
- Cache is configurable and can be disabled.
- TTL is configurable.
- Support standard Laravel cache drivers; Redis is not mandatory.
- Cache suitable term collections, trees, ancestors, descendants, and breadcrumbs.
- Invalidate affected cache entries after mutations.
- Provide per-Taxonomy and global cache clearing.
- Database remains source of truth.

## 16. Native media integration
Spatie Laravel Media Library is a mandatory native dependency of the core package. The `Term` model implements Spatie's `HasMedia` contract and uses `InteractsWithMedia`. Each Term can have multiple images and files. Collections, storage disks, MIME allowlists, and conversions are configurable in `config/taxonomy-media.php`; conversions support Spatie fit modes (`contain`, `max`, `fill`, `fill-max`, `stretch`, `crop`) and crop positions for `crop`, while omitting fit preserves the legacy width/height behavior. The shipped defaults are `images` and `attachments`. The featured image references one of the Term's existing images through a custom property rather than duplicating the file. Spatie's database migration is never duplicated or run automatically by the package; installation documents publishing and running it explicitly.

## 17. Validation and exceptions
Use Laravel Validator where appropriate. Provide domain-specific exceptions and translatable messages. Distinguish configuration, domain, and database errors. Do not unnecessarily wrap or swallow database exceptions.

Expected exception types include:
- `TaxonomyNotFoundException`
- `TermNotFoundException`
- `InvalidTermException`
- `DuplicateSlugException`
- `DuplicateNameException`
- `InvalidParentException`
- `CircularHierarchyException`
- `AssignmentNotAllowedException`
- `SingleAssignmentViolationException`

Additional exceptions are allowed only for distinct, meaningful failure conditions.

## 18. Explicit exclusions
Do not implement:
- SEO, canonical URLs, OpenGraph, robots, sitemap, or URL management
- Audit logging
- Import/export
- Authorization, roles, or permissions
- UI, admin panel, routes, or controllers
- Custom Fields system
- Database-stored Taxonomy Type definitions
- Runtime programmatic Taxonomy registration
- Core file-management system beyond the Spatie Media Library integration
- CMS-specific content models or behavior
- Translation grouping across languages

## 19. Definition of done
The package is production-ready only when approved requirements are implemented, public APIs are documented, domain/data integrity rules are tested, all four database engines are tested, static analysis and formatting pass, docs match actual behavior, and no known critical issue remains.
