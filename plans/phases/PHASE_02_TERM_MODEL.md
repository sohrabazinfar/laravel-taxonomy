# Phase 02 — Database and Term Model

## Objective
Deliver the database and term model capability within the approved scope.

## Prerequisites
Read `AI_GUIDE.md`, `docs/SPECIFICATION.md`, `docs/ARCHITECTURE.md`, `docs/DATABASE.md`, `docs/PUBLIC_API.md`, `docs/DECISIONS.md`, and `plans/ROADMAP.md`.

## Scope
- Design portable terms and polymorphic pivot migrations from `docs/DATABASE.md`.
- Implement fixed internal Term Eloquent model.
- Implement status enum and SoftDeletes support.
- Add required relationships, casts, scopes/helpers only where needed.
- Add basic create/read/update persistence services and exceptions.

## Acceptance criteria
- [ ] Migrations run and roll back where supported.
- [ ] Term fields and relationships match the specification.
- [ ] Term model is not configurable/replacable.
- [ ] Basic persistence behavior has Pest coverage.
- [ ] No hierarchy, assignment policy, or advanced query builder is pulled forward.

## Constraints
- Pay special attention to portable indexes and nullable parent foreign key.
- Record any database-specific limitation; do not silently weaken requirements.

## Required agent procedure
1. Inspect current repository and phase dependencies.
2. Present a planning-only proposal with expected files, risks, commands, tests, and acceptance criteria.
3. Wait for explicit user approval before changing files.
4. Implement only this phase.
5. Execute tests and quality checks; report actual results.
6. Update `docs/DEVELOPMENT_STATUS.md` factually.
7. Stop after this phase and wait for approval.
