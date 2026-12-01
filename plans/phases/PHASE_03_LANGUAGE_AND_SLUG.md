# Phase 03 — Language and Slug Management

## Objective
Deliver the language and slug management capability within the approved scope.

## Prerequisites
Read `AI_GUIDE.md`, `docs/SPECIFICATION.md`, `docs/ARCHITECTURE.md`, `docs/DATABASE.md`, `docs/PUBLIC_API.md`, `docs/DECISIONS.md`, and `plans/ROADMAP.md`.

## Scope
- Implement global language/default language resolution.
- Implement per-Taxonomy allowed language inheritance and wildcard behavior.
- Reject invalid languages with a clear exception; no fallback.
- Implement automatic/manual slug handling and configurable auto-generation.
- Implement uniqueness rules scoped globally by taxonomy + language.
- Implement automatic numeric suffix for generated slug collisions and exception for manual duplicate.

## Acceptance criteria
- [ ] Default language is applied when omitted.
- [ ] Invalid language is rejected.
- [ ] Different languages may reuse names/slugs.
- [ ] Name and slug uniqueness are independently configurable.
- [ ] Generated collisions receive deterministic available suffixes.
- [ ] Manual duplicate slug throws the documented exception.
- [ ] Tests cover supported database behavior available in CI.

## Constraints
- Do not implement translation groups.
- Do not scope uniqueness to siblings.

## Required agent procedure
1. Inspect current repository and phase dependencies.
2. Present a planning-only proposal with expected files, risks, commands, tests, and acceptance criteria.
3. Wait for explicit user approval before changing files.
4. Implement only this phase.
5. Execute tests and quality checks; report actual results.
6. Update `docs/DEVELOPMENT_STATUS.md` factually.
7. Stop after this phase and wait for approval.
