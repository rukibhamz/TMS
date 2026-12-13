# Phase 7 — UAT and go-live checklist

## Environments
- [ ] Staging API + web pointed at shared MySQL/Redis
- [ ] Admin Integrations: Microsoft SSO saved and Sign in with Microsoft works
- [ ] LLM connection set (or confirmed local router fallback)
- [ ] Evidence storage: SharePoint or local disk verified

## Two-department UAT
Use Department A and Department B with staff + HOD each.

### Department A — staff
- [ ] Sign in, see only own assigned tasks
- [ ] Create task linked to a goal; appears on Schedule for due/start day
- [ ] Complete task; linked schedule block marked done
- [ ] Upload evidence; HOD can verify/return
- [ ] Request extension; appears in HOD Approvals

### Department A — HOD
- [ ] Assignments queue: assign unassigned programme/goal tasks
- [ ] Create bucket; assign task into bucket
- [ ] Verify evidence; approve/reject extension
- [ ] Scorecard + appraisal for A staff only
- [ ] Ask chatbot: department summary; cannot see Department B individual KPI

### Department B — isolation
- [ ] Staff B cannot open Department A tasks or appraisals
- [ ] HOD B Ask cannot retrieve Department A staff KPI via phrasing or IDs

### Cross-cutting
- [ ] Floating chat (eligible roles) and `/ask` match permissions
- [ ] Admin: users, departments edit, periods, integrations, audit log
- [ ] Dashboards/charts numbers match KPI views for same period

### Finance (Phase 8)
- [ ] Staff creates draft + attaches file; submits under ₦1,000 → HOD only; HOD approves → staff notified
- [ ] Staff submits ≥ ₦1,000 → HOD then Finance; Finance user sees queue and attachment; approves → staff notified
- [ ] Other-department HOD cannot act; staff cannot see another user’s request
- [ ] Finance role cannot create requests; can list and act on finance step

## Backup / restore
- [ ] Take MySQL dump of staging (`mysqldump` or managed backup)
- [ ] Restore into a scratch database
- [ ] Run `php artisan migrate --force` if needed; confirm login + sample task/KPI rows
- [ ] Record restore time and owner in the ops log

## Go-live
- [ ] Production Entra app redirect URIs match API callback
- [ ] `BOOTSTRAP_ADMIN_EMAILS` set before first admin login
- [ ] Queue worker + scheduler running (notifications, KPI jobs)
- [ ] Training: staff (tasks/schedule/evidence/finance request), HOD (assign/approve/appraise/finance HOD step), HR (cycles/KPI), Finance (spend approval ≥ threshold)

## Training notes (short)
See `docs/ops/training-notes.md`.
