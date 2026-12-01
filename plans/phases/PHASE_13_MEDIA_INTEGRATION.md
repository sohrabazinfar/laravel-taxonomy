# Phase 13 — Optional Media Integration

## Objective
Deliver the optional media integration capability within the approved scope.

## Prerequisites
Read `AI_GUIDE.md`, `docs/SPECIFICATION.md`, `docs/ARCHITECTURE.md`, `docs/DATABASE.md`, `docs/PUBLIC_API.md`, `docs/DECISIONS.md`, and `plans/ROADMAP.md`.

## Scope
- Plan a separate integration package for Spatie Laravel Media Library.
- Keep core package free of Spatie dependency.
- Support multiple images/files per Term.
- Implement proposed `images`, `featured`, and `attachments` collections if confirmed by integration design.
- Define featured image as a reference to an existing image in the Term image collection.
- Define DB/filesystem failure and compensation behavior.

## Acceptance criteria
- [ ] Integration installs independently alongside core.
- [ ] Core tests pass without Spatie installed.
- [ ] Multiple media attachments work per Term.
- [ ] Featured image does not duplicate the underlying file.
- [ ] Integration behavior and failure handling are documented and tested.

## Constraints
- This phase is optional and must not block core release.
- Do not modify core requirements to accommodate Spatie.

## Required agent procedure
1. Inspect current repository and phase dependencies.
2. Present a planning-only proposal with expected files, risks, commands, tests, and acceptance criteria.
3. Wait for explicit user approval before changing files.
4. Implement only this phase.
5. Execute tests and quality checks; report actual results.
6. Update `docs/DEVELOPMENT_STATUS.md` factually.
7. Stop after this phase and wait for approval.
