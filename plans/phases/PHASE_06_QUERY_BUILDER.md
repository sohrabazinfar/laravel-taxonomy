# Phase 06 — Query API

## Objective
Deliver the query api capability within the approved scope.

## Prerequisites
Read `AI_GUIDE.md`, `docs/SPECIFICATION.md`, `docs/ARCHITECTURE.md`, `docs/DATABASE.md`, `docs/PUBLIC_API.md`, `docs/DECISIONS.md`, and `plans/ROADMAP.md`.

## Scope
- Implement central facade entry point for Term queries.
- Implement Eloquent-compatible query builder.
- Add taxonomy/language/status/name/slug/parent filters.
- Add roots, children, ancestors, descendants, ordering, and pagination.
- Add metadata filter integration or coordinate its final implementation with Phase 07.

## Acceptance criteria
- [ ] Illustrative fluent query in `docs/PUBLIC_API.md` is supported in final form.
- [ ] Query results remain Eloquent Terms.
- [ ] Filters compose predictably.
- [ ] Pagination and ordering are tested.
- [ ] Public methods are typed and documented.
- [ ] No independent query engine is introduced.

## Constraints
- Keep public API small and IDE-friendly.
- Do not expose internal implementation classes as stable public API.

## Required agent procedure
1. Inspect current repository and phase dependencies.
2. Present a planning-only proposal with expected files, risks, commands, tests, and acceptance criteria.
3. Wait for explicit user approval before changing files.
4. Implement only this phase.
5. Execute tests and quality checks; report actual results.
6. Update `docs/DEVELOPMENT_STATUS.md` factually.
7. Stop after this phase and wait for approval.
