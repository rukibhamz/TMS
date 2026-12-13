# Phase 0 + 1 implementation plan

Status: **in progress / scaffolding complete** — Entra credentials still needed for live SSO test.

Scope only: monorepo, foundation auth/org, periods, audit, app shell. No goals, tasks, programmes, evidence, KPI, dashboards or chatbot.

---

## Phase 0 — Setup

### Deliverables
- Monorepo with `/apps/web`, `/apps/api`, `/docs`, `/.cursor/rules`
- Root tooling: `.gitignore`, optional root `README` scripts, `pnpm`/`npm` workspace note for web only (API uses Composer)
- Local env templates: `apps/api/.env.example`, `apps/web/.env.example`
- CI stub: GitHub Actions lint/test on PR (API PHPUnit + web typecheck)
- Docs for hosting checklist (Oracle VM, MySQL, Redis, Cloudflare, Entra, SharePoint) — ops notes in `docs/ops/phase-0-checklist.md`, not automated from this machine

### Out of Phase 0 code
- Actual Oracle/Cloudflare/Entra/SharePoint provisioning (manual; checklist only)
- Horizon/production Supervisor configs beyond example files

### Files to create (Phase 0)
```
.gitignore
package.json                          # optional workspace helper scripts
apps/web/                             # Next.js App Router scaffold
apps/web/.env.example
apps/web/package.json
apps/web/tsconfig.json
apps/web/next.config.ts
apps/web/tailwind.config.ts
apps/web/src/app/layout.tsx
apps/web/src/app/page.tsx             # redirects to sign-in or dashboard
apps/api/                             # Laravel 11 scaffold
apps/api/.env.example
apps/api/composer.json
apps/api/config/*                     # sanctum, cors, session, services (azure)
apps/api/routes/web.php               # auth redirects
apps/api/routes/api.php               # /api/v1
.github/workflows/ci.yml
docs/ops/phase-0-checklist.md
docs/openapi/openapi.yaml             # stub: auth + me + org endpoints
```

### Local assumptions (XAMPP / Windows)
- MySQL 8 via XAMPP; Redis optional locally (file/database queue fallback documented)
- API at `http://localhost:8000`, web at `http://localhost:3000`
- `SESSION_DOMAIN=localhost`, Sanctum stateful domains include localhost ports

---

## Phase 1 — Foundation

### Deliverables
1. Entra ID sign-in (Socialite Microsoft) + Sanctum SPA cookie session
2. Users provisioned on first login from Entra claims; Admin assigns department/role/manager
3. Departments (tree: `parent_id`, `head_user_id`)
4. Roles via `spatie/laravel-permission`: Staff, HOD, Executive, HR, Admin (Finance reserved, unused)
5. Laravel policies + query scopes: department/role checks centralised
6. Periods: quarter/year, open/closed
7. Append-only audit log (logins, permission denials at minimum)
8. Next.js app shell: sidebar nav (role-gated), top bar (period selector stub, notifications stub, profile), sign-in page

### Data model (migrations only)
From `02-data-model.md`, Phase 1 tables:
- `users` (+ soft deletes): entra_oid, name, email, job_title, department_id, manager_id, status
- `departments`: name, parent_id, head_user_id
- `periods`: name, type, starts_on, ends_on, status
- `audit_logs`: actor_id, action, entity_type, entity_id, ip, metadata (json), created_at (no updated_at / no soft delete)
- Spatie permission tables: `roles`, `permissions`, `model_has_roles`, etc.
- Laravel default: `sessions`, `personal_access_tokens` if needed (prefer cookie SPA only)

Not in Phase 1: goals, tasks, evidence, appraisals, programmes, KPI, chat, workflows, notifications table (top-bar stub only).

### API endpoints (Phase 1)
| Method | Path | Notes |
|---|---|---|
| GET | `/auth/microsoft` | Redirect to Entra |
| GET | `/auth/microsoft/callback` | Set session cookie, redirect to FRONTEND_URL |
| POST | `/auth/logout` | Destroy session |
| GET | `/api/v1/me` | Current user + roles + department |
| GET/POST | `/api/v1/users` | Admin list/create-assign; HOD limited |
| GET/PATCH | `/api/v1/users/{id}` | Admin; self limited fields |
| GET/POST | `/api/v1/departments` | Admin write; authenticated read scoped |
| GET/PATCH | `/api/v1/departments/{id}` | Admin |
| GET/POST | `/api/v1/periods` | Admin write; all authenticated read |
| GET/PATCH | `/api/v1/periods/{id}` | Admin |
| GET | `/api/v1/audit-logs` | Admin only |

Each: Form Request, Resource, Policy, feature test.

### Frontend screens (Phase 1)
- `/sign-in` — Sign in with Microsoft
- `/` or `/dashboard` — placeholder “My Dashboard” shell (empty metrics)
- `/admin/users`, `/admin/departments`, `/admin/periods`, `/admin/audit-log` — Admin only
- Shared: `AppShell` (sidebar + top bar), auth gate, permission-denied state

Nav items for later phases visible but disabled or hidden until those phases ship (prefer hide by feature flag / role only show Admin + Dashboard for now).

### Packages
**API:** `laravel/socialite`, `socialiteproviders/microsoft`, `laravel/sanctum`, `spatie/laravel-permission`, `spatie/laravel-activitylog` (optional; prefer dedicated `audit_logs` for PRD events)

**Web:** Next.js 15, TypeScript strict, Tailwind, shadcn/ui, TanStack Query

### Tests (definition of done for Phase 1)
- Feature: Microsoft callback creates user; second login does not duplicate
- Feature: unauthenticated `/api/v1/me` → 401
- Feature: Staff cannot list all users / cannot read audit log
- Feature: Admin can CRUD departments and periods
- Feature: closed period remains readable; writes forbidden if we add write guards later (read-only flag on model)
- Permission matrix smoke: Staff, HOD, Executive, HR, Admin against `/me`, `/users`, `/departments`, `/periods`, `/audit-logs`
- Manual: Entra SSO on staging once app registration exists

### Implementation order (after approval)
1. Scaffold Laravel + Next.js monorepo + env examples + CI stub + ops checklist
2. Migrations + models + seeders (roles, sample departments, admin mapping note)
3. Auth (Socialite + Sanctum CORS/session) + `/me`
4. Policies/scopes + Users/Departments/Periods/Audit APIs + tests
5. OpenAPI stub for Phase 1 routes
6. Web: shadcn theme, shell, sign-in, admin screens wired to API
7. Run tests; fix failures

### Explicitly not building yet
Goals, tasks, schedules, evidence, appraisals, KPI, programmes, dashboards, chatbot, finance, SharePoint uploads, notifications backend, workflow engine.

---

## Approval checklist

Confirm or adjust before coding:
- [ ] Local stack: XAMPP MySQL must be started for migrate (tests use sqlite)
- [x] Entra: real Azure app registration (user will create); no local mock login
- [x] Role names exactly: `staff`, `hod`, `executive`, `hr`, `admin`
- [x] Proceed with scaffolding as listed above
- [x] Bootstrap admins via `BOOTSTRAP_ADMIN_EMAILS` on first provision
