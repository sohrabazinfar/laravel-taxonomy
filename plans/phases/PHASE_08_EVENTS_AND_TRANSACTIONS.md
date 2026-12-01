# Phase 08 — Events and Transactions

## Objective
Deliver the events and transactions capability within the approved scope.

## Prerequisites
Read `AI_GUIDE.md`, `docs/SPECIFICATION.md`, `docs/ARCHITECTURE.md`, `docs/DATABASE.md`, `docs/PUBLIC_API.md`, `docs/DECISIONS.md`, and `plans/ROADMAP.md`.

## Scope
- Implement approved lifecycle event classes and payloads.
- Implement vetoable pre-operation event behavior.
- Implement successful post-operation event behavior.
- Apply Laravel transactions to important multi-step operations.
- Implement after-commit dispatch semantics.
- Document event order and behavior on transaction rollback.

## Acceptance criteria
- [ ] All approved event categories are covered.
- [ ] Veto prevents the relevant operation.
- [ ] Failed/rolled-back operations do not emit successful post-operation events.
- [ ] After-commit events fire only after successful commit.
- [ ] Listeners remain application-owned.
- [ ] Tests cover transaction and rollback behavior.

## Constraints
- Choose clear bulk event semantics without bypassing events.
- Do not build a custom event framework.

## Required agent procedure
1. Inspect current repository and phase dependencies.
2. Present a planning-only proposal with expected files, risks, commands, tests, and acceptance criteria.
3. Wait for explicit user approval before changing files.
4. Implement only this phase.
5. Execute tests and quality checks; report actual results.
6. Update `docs/DEVELOPMENT_STATUS.md` factually.
7. Stop after this phase and wait for approval.
