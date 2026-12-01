# Phase 09 — Bulk Operations

## Objective
Deliver the bulk operations capability within the approved scope.

## Prerequisites
Read `AI_GUIDE.md`, `docs/SPECIFICATION.md`, `docs/ARCHITECTURE.md`, `docs/DATABASE.md`, `docs/PUBLIC_API.md`, `docs/DECISIONS.md`, and `plans/ROADMAP.md`.

## Scope
- Implement createMany and updateMany.
- Implement deleteMany and restoreMany.
- Implement publishMany and archiveMany.
- Implement attachMany and detachMany.
- Implement reorder bulk API.
- Support optional atomic execution and documented failure behavior.

## Acceptance criteria
- [ ] Every approved bulk operation exists and is documented.
- [ ] Bulk operations enforce the same domain rules as individual operations.
- [ ] Atomic mode rolls back on failure.
- [ ] Events and cache invalidation are consistent and documented.
- [ ] Failure behavior is deterministic and tested.

## Constraints
- Do not use raw bulk SQL that bypasses required events or domain constraints.
- Avoid N+1 where practical without bypassing behavior.

## Required agent procedure
1. Inspect current repository and phase dependencies.
2. Present a planning-only proposal with expected files, risks, commands, tests, and acceptance criteria.
3. Wait for explicit user approval before changing files.
4. Implement only this phase.
5. Execute tests and quality checks; report actual results.
6. Update `docs/DEVELOPMENT_STATUS.md` factually.
7. Stop after this phase and wait for approval.
