# Phase 7 implementation plan — Hardening and launch

Status: **code slice done** — permission tests, assignment queue, chat eval set, OpenAPI; ops checklist in `docs/ops/phase-7-uat-checklist.md`.

Scope (from `00-overview.md` / `10`): security and access tests, UAT with two departments, backup restore test, training, go-live.

## Code deliverables (this slice)

1. Expanded permission matrix coverage (integrations, buckets, chat, assignment queue)
2. HOD **Assignments** queue UI (`/assignments`) for unassigned tasks
3. Chat evaluation fixture (≥30 questions) + router smoke test
4. OpenAPI updated for integrations / knowledge / buckets / unassigned tasks

## Ops / staging (manual)

- [ ] UAT with two departments (staff + HOD flows)
- [ ] Backup restore test documented
- [ ] Entra SSO live check with Admin Integrations settings
- [ ] Training notes / go-live checklist

## Acceptance

- Staff cannot open unassigned queue or chat
- HOD can assign from queue → schedule item created
- Eval set present and sample local-router mappings hold
