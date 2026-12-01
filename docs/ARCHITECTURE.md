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
- `Services`: domain operations and orchestration.
- `Builders`: Eloquent-compatible query/tree builders.
- `Events`: package lifecycle events.
- `Exceptions`: configuration and domain exceptions.
- `Enums`: stable finite values such as statuses.
- `Support`: small internal utilities; avoid turning it into a miscellaneous dumping ground.
- Service provider: configuration merge/publish, migrations, bindings, and package bootstrapping.
- Facade: thin entry point delegating to services.

## Dependency direction
Public Facade and model trait delegate to services. Services coordinate Eloquent models, validation, transactions, events, and cache. Query builders should use Eloquent/database facilities. Avoid circular dependencies and service-locator usage scattered through the code.

## Extensibility
Do not add generic plugin systems or arbitrary extension registries. Use Laravel's normal container, contracts where genuinely needed, and documented events.

## Core and media separation
The core package must not require Spatie Media Library. Media support belongs in a separate optional integration.

## Simplicity
Prefer Laravel conventions and a small number of focused classes. An abstraction must solve a concrete problem, not merely anticipate hypothetical future requirements.
