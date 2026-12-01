# Implementation Roadmap

Develop one phase at a time. Every phase requires a planning proposal and explicit user approval before file changes. Do not proceed automatically to the next phase.

| Phase | Name | Main output | Dependency |
|---|---|---|---|
| 01 | Package Foundation | Composer/package bootstrap, provider, config, Pest setup | None |
| 02 | Database and Term Model | Migration, Term model, enums, basic persistence | 01 |
| 03 | Language and Slug | Language rules, slug generation, uniqueness | 02 |
| 04 | Hierarchy | Adjacency list, tree operations, ordering, deletion policies | 02–03 |
| 05 | Eloquent Integration | Morph pivot, contract, trait, assignment constraints | 02–03 |
| 06 | Query Builder | Eloquent-compatible public query API | 02–05 |
| 07 | Metadata and Lifecycle | Metadata API/query, status, soft deletes | 02–06 |
| 08 | Events and Transactions | Lifecycle events, veto, after-commit semantics | 02–07 |
| 09 | Bulk Operations | Bulk APIs with domain rules and atomic option | 02–08 |
| 10 | Caching | Cache layer and invalidation | 02–09 |
| 11 | Database Compatibility | Four-engine verification, CI, static analysis, formatting | 01–10 |
| 12 | Documentation and Release | Complete docs, examples, release readiness | 01–11 |
| 13 | Optional Media Integration | Separate Spatie integration | Core stable (Phase 12) |

## Phase completion
A phase is complete only when its own acceptance criteria pass, relevant regression tests pass, documentation/status is updated, and the user accepts the completion report.

Phase 13 is a separate optional project and must not block or add dependencies to core.
