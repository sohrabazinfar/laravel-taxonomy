# Release Readiness

This document defines the release checklist for `sohrabazinfar/laravel-taxonomy`. It records process and readiness only.

> **No release has been published.** The repository has no Git tag and the package is not on Packagist. Creating a tag, publishing to Packagist, and announcing a version all require separate authorization.

## Target release

| Item | Value |
|---|---|
| Package | `sohrabazinfar/laravel-taxonomy` |
| Namespace | `SohrabAzinfar\Taxonomy` |
| License | MIT |
| Intended first version | `1.0.0` |
| Minimum PHP | 8.4 |
| Minimum Laravel | 13 |

## Pre-release checklist

### Code and behavior

- [x] All roadmap phases through Phase 11 are complete.
- [x] Public API documented against the implemented source.
- [x] No undocumented public API is relied on by the documentation.
- [x] Media, SEO, permissions, audit logging, import/export, routes, and UI remain out of scope.
- [x] No CMS-specific dependency or assumption in core.

### Quality gates

Run from the repository root with the project's PHP 8.4 binary:

- [x] `vendor/bin/pest` — full suite passes.
- [x] `vendor/bin/pint --test` — formatting passes.
- [x] `vendor/bin/phpstan analyse --no-progress --memory-limit=1G` — level 6 passes.
- [x] `composer validate --strict --no-check-publish` — `composer.json` is valid.

### Cross-database verification

- [x] SQLite.
- [x] MySQL 8.4.
- [x] MariaDB 11.4.
- [x] PostgreSQL 16.

All four are exercised by `.github/workflows/ci.yml`. A release requires a green run on the release commit.

### Documentation

- [x] `README.md` provides an accurate introduction and documentation index.
- [x] `docs/INSTALLATION.md` matches the real installation path (Git VCS repository).
- [x] `docs/USAGE.md` covers configuration, Terms, languages, hierarchy, assignments, queries, metadata, lifecycle, deletion, events, bulk, cache, and exceptions.
- [x] `docs/EXAMPLES.md` examples are labeled illustrative.
- [x] Known limitations are disclosed in `docs/USAGE.md` and `docs/DEVELOPMENT_STATUS.md`.
- [x] No claim of Packagist availability or a tagged release.

### Package metadata

- [x] `composer.json` name, description, license, keywords, and requirements are correct.
- [x] `homepage` and `support` point to the GitHub repository.
- [x] Package discovery registers `TaxonomyServiceProvider`.
- [ ] Version tag — intentionally not created.
- [ ] Packagist submission — intentionally not performed.

## Release procedure (requires separate authorization)

1. Confirm the release commit is the exact commit that passed the four-database CI matrix.
2. Confirm the working tree is clean and `main` is synchronized with `origin/main`.
3. Create a signed or annotated tag `v1.0.0` on that commit and push it. **Not performed.**
4. Submit the repository URL to Packagist or configure the Packagist integration. **Not performed.**
5. Verify installation in a clean Laravel application using the released constraint instead of `dev-main`.
6. Publish release notes listing supported engines and known limitations.

## Post-release verification

After an authorized release, verify in a clean application:

```bash
composer require sohrabazinfar/laravel-taxonomy:^1.0
php artisan vendor:publish --tag=taxonomy-config
php artisan migrate
```

Then run the installation smoke check from [INSTALLATION.md](INSTALLATION.md#verify-the-installation).

## Known limitations at release readiness

- Real cross-process single-mode assignment contention is not automated; only locking SQL generation is verified.
- Direct Eloquent writes bypass package rules, events, and cache invalidation.
- Metadata keys are flat; nested JSON path filtering is unsupported.
- JSON object member order is not guaranteed.
- `cursorPaginate()` is unsupported for tree-traversal ordering.
- A shared cache store is required for multi-server deployments.
- No `forceDeleteMany()` exists.
- PostgreSQL `REPEATABLE READ` is not guaranteed safe for single-mode assignment.
- Optional media integration is a separate, unimplemented project.
