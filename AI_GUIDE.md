# AI Development Guide — Laravel Taxonomy

## Mission
Develop `sohrabazinfar/laravel-taxonomy`, namespace `SohrabAzinfar\Taxonomy`, as a reusable Laravel package for managing Taxonomy Types, Terms, hierarchies, languages, and polymorphic assignments.

This repository's approved requirements are in `docs/SPECIFICATION.md`. Architecture constraints are in `docs/ARCHITECTURE.md`; public API expectations are in `docs/PUBLIC_API.md`; database requirements are in `docs/DATABASE.md`; decisions are recorded in `docs/DECISIONS.md`; execution order is in `plans/ROADMAP.md`.

These documents are the source of truth. Read them before starting work.

## Mandatory operating rules
1. Work on **one phase at a time**. Never start the next phase without explicit user approval.
2. At the start of a phase, inspect the repository and relevant documents. Present a concise plan: objective, files expected to change, implementation approach, risks, tests, and acceptance criteria.
3. Do not create, modify, move, or delete files until the user approves that phase's plan.
4. Implement only the approved phase. Do not add features, dependencies, abstractions, or refactors outside its scope.
5. Do not reopen approved decisions. Raise an issue only when a concrete contradiction, data-integrity risk, or technical impossibility is found.
6. Resolve ordinary implementation details using the simplest maintainable Laravel convention. Ask the user only when a decision changes public behavior, compatibility, persisted data, or approved scope.
7. Do not repeatedly rewrite documentation or perform open-ended remediation. A phase is complete when its stated acceptance criteria pass.
8. Never claim a test, command, migration, or quality check passed unless it was actually executed successfully.
9. Keep the implementation compatible with PHP 8.4+ and Laravel 13+.
10. Do not add CMS-specific assumptions or dependencies to the core package.

## Phase workflow
For each phase:
1. Read its `plans/phases/PHASE_XX_*.md` file and all referenced specifications.
2. Inspect current repository state; do not assume it matches an earlier report.
3. Provide a planning-only response and wait for approval.
4. Implement the approved scope.
5. Run the phase tests and relevant regression tests.
6. Update `docs/DEVELOPMENT_STATUS.md` with factual progress and test results.
7. Update `docs/DECISIONS.md` only if a genuinely new decision was approved.
8. Report files created/modified, commands run, results, limitations, and the next phase proposal.
9. Stop and wait for approval.

## Phase status rules
Use only these statuses in `docs/DEVELOPMENT_STATUS.md`:
- `NOT STARTED`
- `PLANNED`
- `IN PROGRESS`
- `BLOCKED`
- `COMPLETE`

Do not mark a phase COMPLETE until every acceptance criterion is met and required tests have actually passed. If a required external service/database is unavailable, report the limitation and do not imply compatibility was verified.

## Change control
If a requirement appears ambiguous:
- First search the specification, architecture, public API, database, and decision log.
- If the detail is already settled, follow it.
- If it is an implementation detail with no public behavioral impact, choose the simplest safe implementation and document it briefly.
- If it changes approved behavior, stop and ask one focused question with the exact conflict and smallest viable options.

Do not create a new architecture or scope document without approval. Keep the existing documents authoritative.

## Quality requirements
- Pest tests for public behavior and domain invariants.
- Laravel Pint formatting.
- PHPStan/Larastan analysis at a level agreed during foundation setup.
- CI coverage for MySQL, MariaDB, PostgreSQL, and SQLite.
- No unsupported claims in README or docs.
- No hidden database-specific assumptions.

## Initial instruction
Begin with Phase 01 only. First perform a repository assessment and provide a planning-only implementation plan. Do not modify files until the user explicitly approves.
