# Release Readiness

This document defines the release checklist for the two Composer packages in this repository. It records process and readiness only.

> **No release has been published.** The repository has no Git tag and neither package is on Packagist. Creating a tag, publishing to Packagist, splitting the media package into its own repository, and announcing a version all require separate authorization.

## Packages

| Package | Location | Namespace | Status |
|---|---|---|---|
| `sohrabazinfar/laravel-taxonomy` (core) | repository root | `SohrabAzinfar\Taxonomy` | Implemented, merged, CI-verified |
| `sohrabazinfar/laravel-taxonomy-spatie-media` (optional) | `packages/laravel-taxonomy-spatie-media/` | `SohrabAzinfar\TaxonomyMedia` | Implemented, merged, CI-verified |

The media integration is optional. The core package has no dependency on `spatie/laravel-medialibrary`, does not load the media package, and does not register its provider or migrations. Applications that do not install the media package are unaffected.

## Target release

| Item | Value |
|---|---|
| Core package | `sohrabazinfar/laravel-taxonomy` |
| Core namespace | `SohrabAzinfar\Taxonomy` |
| Media package | `sohrabazinfar/laravel-taxonomy-spatie-media` |
| Media namespace | `SohrabAzinfar\TaxonomyMedia` |
| License | MIT (both packages) |
| Intended first version | `1.0.0` (both packages) |
| Minimum PHP | 8.4 |
| Minimum Laravel | 13 |

## Pre-release checklist

### Code and behavior

- [x] All roadmap phases through Phase 13 are complete.
- [x] Phase 13 optional media integration is implemented, merged through PR #1 (merge commit `a2bc33b6fd7d662515229f991b15621a8f847a7e`), and CI-verified.
- [x] Core has no Spatie Media Library dependency; media is a separate optional package.
- [x] Public API documented against the implemented source.
- [x] No undocumented public API is relied on by the documentation.
- [x] SEO, permissions, audit logging, import/export, routes, and UI remain out of scope.
- [x] No CMS-specific dependency or assumption in core.

### Quality gates

Run from the repository root with the project's PHP 8.4 binary for the core package, and from `packages/laravel-taxonomy-spatie-media` for the media package:

- [x] `vendor/bin/pest` — full suite passes for both packages.
- [x] `vendor/bin/pint --test` — formatting passes for both packages.
- [x] `vendor/bin/phpstan analyse --no-progress --memory-limit=1G` — level 6 passes for both packages.
- [x] `composer validate --strict --no-check-publish` — both `composer.json` files are valid.

### Cross-database verification

Verified by the post-merge CI run on `main` ([run `47056251631`](https://github.com/sohrabazinfar/laravel-taxonomy/actions/runs/47056251631), commit `a2bc33b6fd7d662515229f991b15621a8f847a7e`):

- [x] Core on SQLite — 365 passed (975 assertions).
- [x] Core on MySQL 8.4 — 365 passed (975 assertions).
- [x] Core on MariaDB 11.4 — 365 passed (975 assertions).
- [x] Core on PostgreSQL 16 — 365 passed (975 assertions).
- [x] Media on SQLite — 47 passed, 3 expected skips (123 assertions).
- [x] Media on MySQL 8.4 — 50 passed, 0 skipped (129 assertions).
- [x] Media on MariaDB 11.4 — 50 passed, 0 skipped (129 assertions).
- [x] Media on PostgreSQL 16 — 50 passed, 0 skipped (129 assertions).
- [x] Media row-locking and concurrent-add tests passed on all three server engines.

All engines are exercised by `.github/workflows/ci.yml`. A release requires a green run on the release commit.

### Documentation

- [x] `README.md` provides an accurate introduction and documentation index.
- [x] `docs/INSTALLATION.md` matches the real core installation path (private path repository, with VCS as a core-only alternative).
- [x] `docs/PRIVATE_DISTRIBUTION.md` documents the dual path repository installation for both packages, plus CI, production, authentication, and pinning caveats.
- [x] `docs/USAGE.md` covers configuration, Terms, languages, hierarchy, assignments, queries, metadata, lifecycle, deletion, events, bulk, cache, and exceptions.
- [x] `docs/EXAMPLES.md` examples are labeled illustrative.
- [x] `packages/laravel-taxonomy-spatie-media/README.md` and its `docs/` describe the optional integration and its path-repository installation.
- [x] Known limitations are disclosed in `docs/USAGE.md`, `docs/DEVELOPMENT_STATUS.md`, and the media package docs.
- [x] No claim of Packagist availability or a tagged release.

### Package metadata

- [x] Core `composer.json` name, description, license, keywords, and requirements are correct.
- [x] Core `homepage` and `support` point to the GitHub repository.
- [x] Core package discovery registers `TaxonomyServiceProvider`.
- [x] Media `composer.json` name, description, license, keywords, and requirements are correct.
- [x] Media package discovery registers `TaxonomyMediaServiceProvider`.
- [ ] Version tags — intentionally not created.
- [ ] Packagist submissions — intentionally not performed.

### Distribution limitations

While the repository is private and untagged, the supported installation path is documented in [PRIVATE_DISTRIBUTION.md](PRIVATE_DISTRIBUTION.md): a single checkout of this monorepo with two Composer path repositories. That document is authoritative for private installation. A VCS repository can install the core package alone; it cannot expose the media subdirectory.

Independent Packagist publication of the media package is blocked until these are resolved:

- The repository is currently **private**. Packagist cannot crawl a private repository, and public VCS installation will fail.
- The media package currently lives in a **subdirectory** of the core repository (`packages/laravel-taxonomy-spatie-media/`). Packagist maps one `composer.json` per repository root.
- Publishing the media package independently therefore requires a **standalone repository** (a package split) or an explicitly supported alternative distribution arrangement.
- While the package stays in-repo, its `composer.json` uses a Composer **path repository** and a development core constraint (`^1.0@dev || dev-main`). A tagged standalone release must replace these with a normal `^1.0` core constraint.

## Release procedure (requires separate authorization)

1. Confirm the release commit is the exact commit that passed the four-database CI matrix.
2. Confirm the working tree is clean and `main` is synchronized with `origin/main`.
3. Resolve the distribution limitations above for the media package (standalone public repository, or an explicitly supported alternative).
4. Create a signed or annotated core tag `v1.0.0` on the verified commit and push it. **Not performed.**
5. Submit the core repository URL to Packagist or configure the Packagist integration. **Not performed.**
6. Verify core installation in a clean Laravel application using the released constraint instead of `dev-main`.
7. Create the media tag `v1.0.0` on the standalone media repository and push it. **Not performed.**
8. Submit the media repository to Packagist and verify installation against core `^1.0` and Spatie Media Library `^11.23`. **Not performed.**
9. Publish release notes for both packages listing supported engines, the media split, and known limitations. **Not performed.**

The core package can be released before the media package. Releasing core first is recommended so the media package can depend on a published `^1.0` core constraint.

## Post-release verification

After an authorized core release, verify in a clean application:

```bash
composer require sohrabazinfar/laravel-taxonomy:^1.0
php artisan vendor:publish --tag=taxonomy-config
php artisan migrate
```

Then run the installation smoke check from [INSTALLATION.md](INSTALLATION.md#verify-the-installation).

After an authorized media release, verify the optional package against the published core release:

```bash
composer require sohrabazinfar/laravel-taxonomy-spatie-media:^1.0
php artisan vendor:publish --provider="Spatie\MediaLibrary\MediaLibraryServiceProvider" --tag="medialibrary-migrations"
php artisan vendor:publish --tag=taxonomy-media-config
php artisan migrate
```

## Known limitations at release readiness

- Real cross-process single-mode assignment contention is not automated; only locking SQL generation is verified.
- Direct Eloquent writes bypass package rules, events, and cache invalidation.
- Metadata keys are flat; nested JSON path filtering is unsupported.
- JSON object member order is not guaranteed.
- `cursorPaginate()` is unsupported for tree-traversal ordering.
- A shared cache store is required for multi-server deployments.
- No `forceDeleteMany()` exists.
- PostgreSQL `REPEATABLE READ` is not guaranteed safe for single-mode assignment.
- The optional media package is shipped inside this repository and is not independently installable from Packagist until it has a standalone repository or an explicitly supported alternative distribution. Until then, install it with the dual path repository setup in [PRIVATE_DISTRIBUTION.md](PRIVATE_DISTRIBUTION.md).
- The media integration registers no image conversions or responsive images.
- Exactly-one-featured is enforced by the media service, not by a database constraint.
