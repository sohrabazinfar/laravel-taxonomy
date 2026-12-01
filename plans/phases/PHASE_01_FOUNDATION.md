# Phase 01 — Package Foundation

## Objective
Deliver the package foundation capability within the approved scope.

## Prerequisites
Read `AI_GUIDE.md`, `docs/SPECIFICATION.md`, `docs/ARCHITECTURE.md`, `docs/DATABASE.md`, `docs/PUBLIC_API.md`, `docs/DECISIONS.md`, and `plans/ROADMAP.md`.

## Scope
- Inspect repository and current Composer/package state.
- Establish package metadata and autoloading for `sohrabazinfar/laravel-taxonomy` and `SohrabAzinfar\\Taxonomy`.
- Set up Laravel 13+ service provider and package discovery conventions.
- Add/publish `config/taxonomy.php` with the agreed initial schema.
- Set up Pest and package testbench/testing environment appropriate to Laravel 13.
- Add minimal provider/configuration tests.

## Acceptance criteria
- [ ] Composer package can be installed/autoloaded.
- [ ] Laravel discovers the provider using standard package discovery.
- [ ] Configuration is merged and can be published.
- [ ] Tests run successfully in the local supported environment.
- [ ] No domain functionality beyond foundation is added.

## Constraints
- Inspect repository before proposing file changes.
- Do not assume repository is empty.
- No Term schema or domain services in this phase.

## Required agent procedure
1. Inspect current repository and phase dependencies.
2. Present a planning-only proposal with expected files, risks, commands, tests, and acceptance criteria.
3. Wait for explicit user approval before changing files.
4. Implement only this phase.
5. Execute tests and quality checks; report actual results.
6. Update `docs/DEVELOPMENT_STATUS.md` factually.
7. Stop after this phase and wait for approval.
