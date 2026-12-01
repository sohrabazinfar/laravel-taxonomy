# Phase 07 — Metadata and Lifecycle

## Objective
Deliver the metadata and lifecycle capability within the approved scope.

## Prerequisites
Read `AI_GUIDE.md`, `docs/SPECIFICATION.md`, `docs/ARCHITECTURE.md`, `docs/DATABASE.md`, `docs/PUBLIC_API.md`, `docs/DECISIONS.md`, and `plans/ROADMAP.md`.

## Scope
- Implement set/get/remove/get-all metadata operations.
- Implement metadata query filters with cross-engine strategy.
- Implement draft, published, archived status behavior.
- Implement published_at and archived_at semantics.
- Implement soft delete, restore, force delete, only-trashed, and with-trashed APIs.

## Acceptance criteria
- [ ] Metadata supports structured JSON-compatible values.
- [ ] Metadata CRUD and filtering are tested.
- [ ] All three statuses behave consistently.
- [ ] Lifecycle timestamps are correctly maintained.
- [ ] SoftDeletes remain independent of archived status.
- [ ] Restore behavior matches specification.

## Constraints
- No Custom Fields registry/schema.
- Test metadata filtering on all available database engines.

## Required agent procedure
1. Inspect current repository and phase dependencies.
2. Present a planning-only proposal with expected files, risks, commands, tests, and acceptance criteria.
3. Wait for explicit user approval before changing files.
4. Implement only this phase.
5. Execute tests and quality checks; report actual results.
6. Update `docs/DEVELOPMENT_STATUS.md` factually.
7. Stop after this phase and wait for approval.
