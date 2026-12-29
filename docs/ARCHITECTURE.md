# Architecture — Laravel Taxonomy

## Architectural style
Use a pragmatic Service-oriented Laravel package architecture. Do not introduce Clean Architecture, DDD layers, or a separate domain framework.

## Suggested source organization
```text
src/
├── Contracts/
├── Concerns/
├── Models/
├── Services/
├── Builders/
├── Facades/
├── Events/
├── Exceptions/
├── Enums/
├── Support/
└── TaxonomyServiceProvider.php
```
Create only directories/classes that are needed.

## Responsibilities
- `Models`: package-owned Eloquent models, especially Term.
- `Concerns`: reusable Eloquent traits such as HasTaxonomies.
- `Contracts`: public contracts required by consuming models or extension points.
- `Services`: domain operations and orchestration, including `TermMediaService`.
- `Builders`: Eloquent-compatible query/tree builders.
- `Events`: package lifecycle events.
- `Exceptions`: configuration and domain exceptions.
- `Enums`: stable finite values such as statuses.
- `Support`: small internal utilities; avoid turning it into a miscellaneous dumping ground.
- Service provider: configuration merge/publish, migrations, media morph-map and cleanup listener registration, bindings, and package bootstrapping.
- Facade: thin entry point delegating to services.

## Dependency direction
Public Facade and model trait delegate to services. Services coordinate Eloquent models, validation, transactions, events, and cache. Query builders should use Eloquent/database facilities. Avoid circular dependencies and service-locator usage scattered through the code.

## Extensibility
Do not add generic plugin systems or arbitrary extension registries. Use Laravel's normal container, contracts where genuinely needed, and documented events.

## Media integration
Spatie Media Library is a mandatory native dependency of the core package. The `Term` model implements `HasMedia` and uses `InteractsWithMedia`. Media collections, disks, MIME allowlists, and conversions are defined in `config/taxonomy-media.php` and registered by `Term::registerMediaCollections()`. `TermMediaService` adds transaction, row-locking, featured-image, and cleanup orchestration without duplicating Spatie APIs. Do not add a second media abstraction or a separate companion package.

## Simplicity
Prefer Laravel conventions and a small number of focused classes. An abstraction must solve a concrete problem, not merely anticipate hypothetical future requirements.
