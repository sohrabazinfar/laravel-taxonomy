# Release Readiness

This document defines the release checklist for `sohrabazinfar/laravel-taxonomy`. It records process and readiness only.

> **No release has been published.** The repository has no Git tag and is not on Packagist. Creating a tag, publishing to Packagist, and announcing a version all require separate authorization.

## Package

| Package | Location | Namespace | Status |
|---|---|---|---|
| `sohrabazinfar/laravel-taxonomy` | repository root | `SohrabAzinfar\Taxonomy` | Implemented, including native Spatie Media Library integration; local verification complete |
| License | MIT | | |
| Intended first version | `1.0.0` | | |
| Minimum PHP | 8.4 | | |
| Minimum Laravel | 13 | | |
| Required media dependency | `spatie/laravel-medialibrary` `^11.0` | | |

Taxonomy and media management are shipped together in the core package.
`spatie/laravel-medialibrary` is a mandatory Composer dependency, and
`Term` implements Spatie's `HasMedia` contract natively. Spatie's database
migration is never duplicated or run automatically by the package;
applications publish and run it explicitly.

## Pre-release checklist

### Code and behavior

- [x] Core taxonomy functionality, public API, events, cache, and bulk operations are preserved.
- [x] Native Spatie Media Library integration is implemented on `Term`.
- [x] Media services, collections, configurable disks and conversions, exceptions, and deletion cleanup live in the core package.
- [x] The obsolete companion media package has been removed along with its path repository and CI jobs.
- [x] Public API is documented against the implemented source.
- [x] SEO, permissions, audit logging, import/export, routes, and UI remain out of scope.
- [x] No CMS-specific dependency or assumption in core.

### Quality gates

Run from the repository root:

- [x] `vendor/bin/pest` — full suite including media tests passed locally on MySQL 8.0 (530 passed, 1436 assertions).
- [x] `vendor/bin/pint --test` — formatting passed.
- [x] `vendor/bin/phpstan analyse --no-progress --memory-limit=1G` — level 6 passed.
- [x] `composer validate --strict --no-check-publish` — `composer.json` is valid.

### Cross-database verification

CI (`.github/workflows/ci.yml`) runs Pest on SQLite plus a MySQL 8.4 / MariaDB 11.4 / PostgreSQL 16 matrix, with the media tests included in every job. Pint, PHPStan level 6, and strict Composer validation run in the SQLite quality job. All database jobs install the extensions required by Spatie Media Library.

A release requires a green CI run on the release commit across all engines.

### Documentation

- [x] `README.md` provides an accurate introduction and documentation index.
- [x] `docs/INSTALLATION.md` covers private path and VCS installation, configuration publishing, package migrations, and publishing Spatie's migration.
- [x] `docs/PRIVATE_DISTRIBUTION.md` documents single-package private installation, CI, production, authentication, and pinning caveats.
- [x] `docs/USAGE.md` covers configuration, Terms, languages, hierarchy, assignments, queries, metadata, lifecycle, deletion, events, bulk, cache, Unicode slug behavior, and exceptions.
- [x] `docs/MEDIA.md` covers media installation, configuration, collections, disks, conversions, fit modes, crop positions, native and service APIs, lifecycle, morph maps, exceptions, and upgrade notes.
- [x] `CHANGELOG.md` records the native media integration, configurable image fitting, breaking changes, and upgrade notes.
- [x] `docs/EXAMPLES.md` examples are labeled illustrative.
- [x] Known limitations are disclosed in `docs/USAGE.md`, `docs/MEDIA.md`, and `docs/DEVELOPMENT_STATUS.md`.
- [x] No claim of Packagist availability or a tagged release.

### Package metadata

- [x] `composer.json` name, description, license, keywords, and requirements are correct.
- [x] `spatie/laravel-medialibrary` is required as `^11.0` and resolves with PHP `^8.4` and Laravel 13.
- [x] `homepage` and `support` point to the GitHub repository.
- [x] Package discovery registers `TaxonomyServiceProvider`.
- [ ] Version tag — intentionally not created.
- [ ] Packagist submission — intentionally not performed.

### Distribution limitations

While the repository is private and untagged, the supported installation path is documented in [PRIVATE_DISTRIBUTION.md](PRIVATE_DISTRIBUTION.md): a single Composer path repository against a local checkout. A VCS repository can also install the package; Packagist publication requires the repository to be public or otherwise crawlable.

## Release procedure (requires separate authorization)

1. Confirm the release commit passed the four-database CI matrix with all media tests.
2. Confirm the working tree is clean and `main` is synchronized with `origin/main`.
3. Create a signed or annotated tag `v1.0.0` on the verified commit and push it. **Not performed.**
4. Submit the repository URL to Packagist or configure the Packagist integration. **Not performed.**
5. Verify installation in a clean Laravel application using the released constraint.
6. Publish release notes listing supported engines and known limitations. **Not performed.**

## Post-release verification

After an authorized release, verify in a clean application:

```bash
composer require sohrabazinfar/laravel-taxonomy:^1.0
php artisan vendor:publish --tag=taxonomy-config
php artisan vendor:publish --tag=taxonomy-media-config
php artisan vendor:publish --provider="Spatie\MediaLibrary\MediaLibraryServiceProvider" --tag="medialibrary-migrations"
php artisan migrate
```

Then run the installation smoke check from [INSTALLATION.md](INSTALLATION.md#verify-the-installation).

## Known limitations at release readiness

- Real cross-process single-mode assignment contention is not automated; only locking SQL generation is verified.
- Direct Eloquent writes bypass package taxonomy rules, events, and cache invalidation.
- Metadata keys are flat; nested JSON path filtering is unsupported.
- JSON object member order is not guaranteed.
- `cursorPaginate()` is unsupported for tree-traversal ordering.
- A shared cache store is required for multi-server deployments.
- No `forceDeleteMany()` exists.
- PostgreSQL `REPEATABLE READ` is not guaranteed safe for single-mode assignment.
- Exactly-one-featured is enforced by the media service, not a database constraint.
- Media upload endpoints, deduplication, and per-Term size limits beyond Spatie configuration are not provided.
- Media cleanup runs from a `TermDeleted` listener before an enclosing transaction commits; do not wrap `TermDeletionService::forceDelete()` in an outer transaction.
