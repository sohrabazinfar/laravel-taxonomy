# Changelog

All notable changes to `sohrabazinfar/laravel-taxonomy` are documented in this
file. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and the project follows semantic versioning once tagged releases begin.

## [Unreleased]

### Added

- Mandatory native `spatie/laravel-medialibrary` `^11.0` dependency in the core package.
- Native Spatie `HasMedia` contract and `InteractsWithMedia` trait on `SohrabAzinfar\Taxonomy\Models\Term`.
- `TermMediaService` with `addImage()`, `addAttachment()`, `addMedia()`, `images()`, `attachments()`, `media()`, `featuredImage()`, `setFeaturedImage()`, `clearFeaturedImage()`, `deleteMedia()`, `purgeForTerms()`, and `purgeOrphanedMedia()`.
- Configurable media collections, storage disks, conversion disks, MIME allowlists, responsive images, and conversions in `config/taxonomy-media.php`.
- `SohrabAzinfar\Taxonomy\Support\MediaCollections` support constants and configuration helpers.
- Native media exceptions: `MediaOperationFailedException` and `InvalidFeaturedMediaException`.
- Configurable Spatie conversion fit modes through the `fit` option: `contain`, `max`, `fill`, `fill-max`, `stretch`, and `crop`.
- Configurable crop positions through `crop_position` with `fit: crop`: `topLeft`, `top`, `topRight`, `left`, `center`, `right`, `bottomLeft`, `bottom`, and `bottomRight`.
- Media configuration validation through `ConfigValidator::validateMedia()`.
- `docs/MEDIA.md` with installation, configuration, native and service APIs, lifecycle, morph maps, exceptions, and upgrade guidance.

### Changed

- Slug generation is Unicode-native instead of ASCII transliteration: Persian, Arabic, Hebrew, Cyrillic, and other scripts are preserved, with NFC normalization, diacritic handling, lowercasing for cased scripts, native digit preservation, and configurable manual slug normalization.
- Taxonomy and media management are shipped together as a single Composer package.
- `Term` media rows store `Term::class` (or the configured morph alias) as `model_type`.
- CI runs the combined taxonomy and media suite on SQLite, MySQL 8.4, MariaDB 11.4, and PostgreSQL 16 with Spatie's required PHP extensions.
- Media conversion configuration without `fit` preserves the previous width/height behavior without implicit cropping.
- Invalid media configuration now raises `InvalidConfigurationException` during boot and media registration.

### Removed

- Obsolete in-repository `packages/laravel-taxonomy-spatie-media` companion package.
- `SohrabAzinfar\TaxonomyMedia\*` namespace and its service provider, configuration, documentation, and tests.
- Adapter classes `TermMediaOwner` and `ReadOnlyTermBuilder`.

### Breaking Changes

- Applications requiring the old companion package must remove
  `sohrabazinfar/laravel-taxonomy-spatie-media` and use the core package instead.
- Media service and exception classes moved from `SohrabAzinfar\TaxonomyMedia\*`
  to `SohrabAzinfar\Taxonomy\*`.
- Existing media rows stored with `model_type = SohrabAzinfar\TaxonomyMedia\Models\TermMediaOwner`
  must be migrated to `SohrabAzinfar\Taxonomy\Models\Term`, or the old morph type
  must be listed in `taxonomy-media.legacy_morph_aliases` during migration.
- Applications calling `Relation::enforceMorphMap()` must include `Term` or the
  configured `taxonomy-media.morph_alias` mapping.
- Invalid or unknown keys in `taxonomy-media` configuration now fail validation
  instead of being silently ignored.

### Upgrade Notes

1. Remove `sohrabazinfar/laravel-taxonomy-spatie-media` from `composer.json` and
   any path repository pointing to its subdirectory.
2. Require the updated core package; Composer installs
   `spatie/laravel-medialibrary` automatically.
3. Replace old `SohrabAzinfar\TaxonomyMedia\*` imports with the matching
   `SohrabAzinfar\Taxonomy\*` classes. See `docs/MEDIA.md` for the mapping table.
4. Migrate legacy media morph types or configure `legacy_morph_aliases` as
   described in `docs/MEDIA.md#upgrading-from-the-old-companion-package`.
5. Publish Spatie's migration if it is not already present and run migrations:

   ```bash
   php artisan vendor:publish --provider="Spatie\MediaLibrary\MediaLibraryServiceProvider" --tag="medialibrary-migrations"
   php artisan migrate
   ```

6. Re-publish `taxonomy-media-config` to review the new optional media options.
   Existing configurations without `fit` continue to behave as before.
