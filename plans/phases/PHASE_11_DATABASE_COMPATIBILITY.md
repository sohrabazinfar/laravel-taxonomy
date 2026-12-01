# Phase 11 — Database Compatibility and Quality

## Objective
Deliver the database compatibility and quality capability within the approved scope.

## Prerequisites
Read `AI_GUIDE.md`, `docs/SPECIFICATION.md`, `docs/ARCHITECTURE.md`, `docs/DATABASE.md`, `docs/PUBLIC_API.md`, `docs/DECISIONS.md`, and `plans/ROADMAP.md`.

## Scope
- Run migrations and core behavior tests against MySQL, MariaDB, PostgreSQL, and SQLite.
- Complete CI matrix for supported engines.
- Run Pest suite, PHPStan/Larastan, and Pint.
- Review indexes, uniqueness, metadata queries, and hierarchy operations for portability.
- Fix verified compatibility defects within approved scope.

## Acceptance criteria
- [ ] CI defines all four database engines.
- [ ] Relevant test suite passes on each configured engine.
- [ ] Static analysis passes at agreed level.
- [ ] Pint passes.
- [ ] Any unavailable engine is explicitly reported as unverified, not claimed compatible.

## Constraints
- Do not claim full support based only on SQLite tests.
- No unrelated refactoring.

## Required agent procedure
1. Inspect current repository and phase dependencies.
2. Present a planning-only proposal with expected files, risks, commands, tests, and acceptance criteria.
3. Wait for explicit user approval before changing files.
4. Implement only this phase.
5. Execute tests and quality checks; report actual results.
6. Update `docs/DEVELOPMENT_STATUS.md` factually.
7. Stop after this phase and wait for approval.
