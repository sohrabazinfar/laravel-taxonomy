# Phase 05 — Eloquent Assignments

## Objective
Deliver the eloquent assignments capability within the approved scope.

## Prerequisites
Read `AI_GUIDE.md`, `docs/SPECIFICATION.md`, `docs/ARCHITECTURE.md`, `docs/DATABASE.md`, `docs/PUBLIC_API.md`, `docs/DECISIONS.md`, and `plans/ROADMAP.md`.

## Scope
- Implement polymorphic many-to-many Term assignment.
- Implement public model contract and `HasTaxonomies` trait.
- Implement attach, detach, sync, terms, and terms-of-taxonomy APIs.
- Enforce per-Taxonomy model allowlists.
- Enforce single and multiple assignment modes in package services.
- Ensure deleting Terms detaches pivot assignments without deleting models.

## Acceptance criteria
- [ ] Models using the contract/trait can query and assign Terms.
- [ ] Polymorphic assignments work for multiple model classes.
- [ ] Single mode prevents more than one Term from the same Taxonomy per model.
- [ ] Multiple mode permits multiple Terms.
- [ ] Disallowed model classes are rejected.
- [ ] Term deletion never deletes assigned models.
- [ ] Tests cover pivot uniqueness and edge cases.

## Constraints
- Trait delegates to shared services; no duplicated domain logic.
- Do not introduce authorization.

## Required agent procedure
1. Inspect current repository and phase dependencies.
2. Present a planning-only proposal with expected files, risks, commands, tests, and acceptance criteria.
3. Wait for explicit user approval before changing files.
4. Implement only this phase.
5. Execute tests and quality checks; report actual results.
6. Update `docs/DEVELOPMENT_STATUS.md` factually.
7. Stop after this phase and wait for approval.
