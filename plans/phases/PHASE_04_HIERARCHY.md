# Phase 04 — Hierarchy Management

## Objective
Deliver the hierarchy management capability within the approved scope.

## Prerequisites
Read `AI_GUIDE.md`, `docs/SPECIFICATION.md`, `docs/ARCHITECTURE.md`, `docs/DATABASE.md`, `docs/PUBLIC_API.md`, `docs/DECISIONS.md`, and `plans/ROADMAP.md`.

## Scope
- Implement adjacency-list parent/children relationships.
- Implement roots, ancestors, descendants, breadcrumbs, and depth.
- Implement moving/reparenting and manual sibling/root ordering.
- Validate taxonomy/language compatibility and hierarchy capability.
- Prevent cycles robustly.
- Implement restrict, cascade, and promote child deletion policies.
- Implement specified soft-delete/force-delete/restore cascade semantics transactionally.

## Acceptance criteria
- [ ] Multiple roots work.
- [ ] Each Term has at most one parent.
- [ ] Cycles are rejected.
- [ ] Flat Taxonomies reject hierarchy operations.
- [ ] Move and reorder preserve valid scoped positions.
- [ ] All three deletion policies behave as specified.
- [ ] Cascade delete, force delete, and restore semantics match the specification.
- [ ] Tests cover edge cases and transaction rollback.

## Constraints
- Use portable queries; do not require recursive CTEs.
- Restore does not automatically restore descendants.

## Required agent procedure
1. Inspect current repository and phase dependencies.
2. Present a planning-only proposal with expected files, risks, commands, tests, and acceptance criteria.
3. Wait for explicit user approval before changing files.
4. Implement only this phase.
5. Execute tests and quality checks; report actual results.
6. Update `docs/DEVELOPMENT_STATUS.md` factually.
7. Stop after this phase and wait for approval.
