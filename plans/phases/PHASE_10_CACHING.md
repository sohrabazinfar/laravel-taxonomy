# Phase 10 — Caching

## Objective
Deliver the caching capability within the approved scope.

## Prerequisites
Read `AI_GUIDE.md`, `docs/SPECIFICATION.md`, `docs/ARCHITECTURE.md`, `docs/DATABASE.md`, `docs/PUBLIC_API.md`, `docs/DECISIONS.md`, and `plans/ROADMAP.md`.

## Scope
- Implement cache abstraction using Laravel cache contracts.
- Implement configurable enabled/TTL behavior.
- Cache suitable Term/tree/ancestor/descendant/breadcrumb reads.
- Invalidate affected keys on every relevant mutation.
- Provide per-Taxonomy and global clearing APIs.

## Acceptance criteria
- [ ] Caching can be disabled.
- [ ] TTL is respected.
- [ ] No Redis dependency exists.
- [ ] Mutations invalidate affected cache entries.
- [ ] Tests prove stale values are not returned after writes.
- [ ] Cache keys isolate taxonomy and language.

## Constraints
- Database remains source of truth.
- Prefer simple deterministic invalidation over complex cache tagging assumptions.

## Required agent procedure
1. Inspect current repository and phase dependencies.
2. Present a planning-only proposal with expected files, risks, commands, tests, and acceptance criteria.
3. Wait for explicit user approval before changing files.
4. Implement only this phase.
5. Execute tests and quality checks; report actual results.
6. Update `docs/DEVELOPMENT_STATUS.md` factually.
7. Stop after this phase and wait for approval.
