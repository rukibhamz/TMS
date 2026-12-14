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

See the [build review and issue register](docs/build-review.md) for the comparison with Asana, Jira, Confluence and Planner, fixes, and remaining release checks.

## Local setup

Use PHP 8.3 or later with Composer, BCMath, GD, ZIP, mbstring and the PDO driver for your database. CI uses Node.js 22.

### 1. API

```bash
cd apps/api
composer install
cp .env.example .env   # if needed
php artisan key:generate  # fresh installs only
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

Without Entra credentials locally, set `ALLOW_LOCAL_LOGIN=true` in `apps/api/.env` and `NEXT_PUBLIC_ALLOW_LOCAL_LOGIN=true` in `apps/web/.env.local`, then use the **admin / hod / staff / finance** buttons on the sign-in page (`APP_ENV=local` only).

### 3. Entra redirect URI

Register Web redirect: `http://localhost:8000/auth/microsoft/callback`

## Tests / CI

```bash
(cd apps/api && php artisan test)
(cd apps/web && npx tsc --noEmit && npm run lint && npm run build)
(cd apps/web && npx playwright install chromium && npm run test:ui)
```

Run these Bash commands from the repository root. Playwright starts the production web build on port 3179 and uses simulated API responses. See [CI](.github/workflows/ci.yml) for the clean install steps.

## Current status

- **Phase 1:** Entra SSO, users/departments/roles, periods, audit, app shell  
- **Routines (early):** `/routines`, history, templates; `routines:close-missed`  
- **Phase 2:** Goals, tasks (immutable baseline + extensions), schedule, approvals, notifications  
- **Phase 3:** Programmes, templates, readiness/RAG, registers, CSV/XLSX import  
- **Phase 4:** Evidence (local/SharePoint driver), scorecards, appraisals, KPI snapshots  
- **Phase 5:** Shared metrics layer, operational dashboards, chart query/builder (Recharts), CSV export  
- **Phase 6** includes Ask, permission-scoped tools and configurable providers with a local fallback.
- **Phase 7** includes the assignments queue, permission tests and chat evaluation fixtures. [Staging acceptance and recovery checks](docs/ops/phase-7-uat-checklist.md) remain open.
- **Phase 8** includes finance requests, attachments, approvals and notifications at `/finance`.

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

Use the [original plan](docs/00-overview.md) with the [decision log](docs/decisions.md) for later scope changes. Configure Microsoft and the approved chat provider in Admin → Integrations.
