# Performance & Workflow Platform (TMS)

Internal platform for goals, work planning, evidence, appraisals, KPI, department programmes, dashboards and a performance chatbot.

## Docs

Start with [`docs/00-overview.md`](docs/00-overview.md). Decisions: [`docs/decisions.md`](docs/decisions.md). Phase 0–1 plan: [`docs/plans/phase-0-1.md`](docs/plans/phase-0-1.md). Entra checklist: [`docs/ops/phase-0-checklist.md`](docs/ops/phase-0-checklist.md).

## Repository layout

```
/apps/web   Next.js 15 (App Router)
/apps/api   Laravel 13 JSON API
/docs       Specs, OpenAPI, decisions, plans
/.cursor/rules
```

## Local setup (Phase 1)

### 1. API

```bash
cd apps/api
cp .env.example .env   # if needed
php artisan key:generate
```

Fill Azure values in `apps/api/.env`:

- `AZURE_TENANT_ID`, `AZURE_CLIENT_ID`, `AZURE_CLIENT_SECRET`
- `AZURE_REDIRECT_URI=http://localhost:8000/auth/microsoft/callback`
- `BOOTSTRAP_ADMIN_EMAILS=you@yourorg.com` (your Entra email → first login is admin)

Database: start XAMPP MySQL, create database `tms`, set `DB_*` in `.env` (see `.env.example`). For a quick local try without MySQL, use sqlite:

```
DB_CONNECTION=sqlite
# and ensure database/database.sqlite exists
```

```bash
php artisan migrate
php artisan db:seed
php artisan serve
```

API: http://localhost:8000

### 2. Web

```bash
cd apps/web
cp .env.example .env.local
npm install
npm run dev
```

App: http://localhost:3000 → Sign in with Microsoft.

Without Entra credentials locally, set `ALLOW_LOCAL_LOGIN=true` in `apps/api/.env` and `NEXT_PUBLIC_ALLOW_LOCAL_LOGIN=true` in `apps/web/.env.local`, then use the **admin / hod / staff** buttons on the sign-in page (`APP_ENV=local` only).

### 3. Entra redirect URI

Register Web redirect: `http://localhost:8000/auth/microsoft/callback`

## Tests / CI

```bash
cd apps/api && php artisan test
cd apps/web && npx tsc --noEmit && npm run lint
```

GitHub Actions: `.github/workflows/ci.yml`

## Current status

- **Phase 1:** Entra SSO, users/departments/roles, periods, audit, app shell  
- **Routines (early):** `/routines`, history, templates; `routines:close-missed`  
- **Phase 2:** Goals, tasks (immutable baseline + extensions), schedule, approvals, notifications  
- **Phase 3:** Programmes, templates, readiness/RAG, registers, CSV/XLSX import  
- **Phase 4:** Evidence (local/SharePoint driver), scorecards, appraisals, KPI snapshots  
- **Phase 5:** Shared metrics layer, operational dashboards, chart query/builder (Recharts), CSV export  
- **Phase 6:** Performance chatbot (tool layer + Ask UI); Claude when keyed, local heuristic otherwise  

### Phase 2 UI
`/goals`, `/tasks`, `/schedule`, `/approvals` · notifications bell in the top bar

### Phase 3 UI
`/programmes`, `/programme-templates`, `/registers`, `/imports`

### Phase 4 UI
`/evidence`, `/scorecards`, `/appraisals`, `/kpi`

### Phase 5 UI
`/dashboards`, `/dashboards/[id]`, `/dashboards/charts` · My Dashboard metrics strip

### Phase 6 UI
`/ask` — HOD / Executive / HR / Admin only

### Activity reports
`/reports` — generate daily/weekly/monthly summaries from completed work; save snapshots; CSV export. Nightly: `reports:generate-activity`.

### Useful artisan commands
```bash
php artisan db:seed
php artisan routines:close-missed
php artisan tasks:notify-due
php artisan reports:generate-activity --range=daily
php artisan kpi:snapshot-period
```

## Build order

Phases 0–8 in `docs/00-overview.md`. Next up: hardening and launch (Phase 7). Set `ANTHROPIC_API_KEY` for live Claude tool-calling.
