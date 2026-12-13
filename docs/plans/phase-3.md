# Phase 3 implementation plan — Programmes, templates, readiness, registers, import

Status: **implemented** — API + web UI shipped; ProgrammesPhase3Test (6) green with Phase 2 suite.

Scope: programmes + templates (generate tasks), readiness/RAG, department lookup lists, risk/commitment/review registers, Planner/workbook import wizard.  
Already shipped early (do not rebuild): thin Routines Today/History + working-days occurrence model; staff activity reports.  
Out of scope: evidence/SharePoint, appraisals, KPI snapshots, chart dashboards, chatbot (Phases 4–6).

Pilot focus: Events-style checklist (areas, owner roles, day offsets) per `docs/04-programmes-and-operations.md`.

---

## Deliverables

1. **Lookup lists** — per-department configurable options (`areas`, `owner_roles`, and register dropdowns); seed defaults for Events pilot  
2. **Programme templates** — phases (windows + day band) + checklist items (ref, title, phase, area, owner role, offset_days)  
3. **Programmes** — create from template; `date_status` including `date_to_be_set`; generate tasks when start date set; recalculate open items on date change (Done never moves; approved-extension items keep due_date)  
4. **Task extensions for programmes** — nullable `programme_id`, `template_item_id`, `ref`, `phase_id`, `area_id`, `owner_role_id`; statuses add `to_verify`, `n_a`; assignee optional (assignment queue)  
5. **Readiness / RAG** — Done ÷ due-to-date (exclude N/A); configurable `readiness_targets`; Green/Amber/Red/To verify; overdue + to-verify counts  
6. **Registers** — risks (Red/Amber completeness flags), commitments (Outcome Ledger), follow-through reviews (90/180/365)  
7. **Import** — upload Excel (preferred) or Planner CSV/export → column mapping → preview + problem report → commit; idempotent on ref/task id; past-due unconfirmed → `to_verify`  
8. **Web UI** — Programmes list/detail, Template editor, Registers tabs, Import wizard; nav updates  
9. **Tests + OpenAPI + decisions** — feature tests for generate/recalc/readiness/import idempotency; OpenAPI + README  

---

## Data model (migrations)

| Table / change | Notes |
|---|---|
| `lookup_lists` | department_id, list_key, options (json); unique (department_id, list_key) |
| `programme_templates` | department_id, name, type, soft deletes |
| `template_phases` | template_id, phase_no, name, window_start_days, window_end_days, day_band |
| `template_items` | template_id, phase_id, ref, title, area_key, owner_role, offset_days |
| `programmes` | department_id, template_id nullable, type, name, location, tier, start_date, end_date, status, date_status, soft deletes |
| `readiness_targets` | department_id, days_to_go_max, target (decimal) |
| `tasks` alter | programme_id, template_item_id, ref, phase_id, area_key, owner_role nullable; goal_id + assignee_id **nullable**; status adds `to_verify`, `n_a` |
| `risks` | programme_id, title, area_key, rating, owner_id, mitigation, deadline, trigger, escalation_route, status |
| `commitments` | programme_id, outcome_type, counterparty, owner_id, next_action, deadline, status, pathway_stage, proof_* links, system_record_ref |
| `reviews` | programme_id, review_type (90/180/365), due_date, status, decision, held_on, question, outcome_summary, proof_link |
| `import_jobs` | source_type, file_name, mapping (json), status, report (json), created_by |

Decimals for readiness targets — never floats. Baseline due dates remain immutable once set; programme date recalc updates `due_date` only for open items without approved extensions.

---

## Domain services

- `ProgrammeService` — create/update; `generateTasks`; `recalculateDueDates` on start_date change  
- `ReadinessService` — % complete, RAG band, overdue/to_verify counts, phase-today from template windows  
- `ImportService` — store file, apply mapping, preview rows + problems, commit (upsert by programme + ref)  
- Register CRUD via thin controllers + policies (flag incomplete Red/Amber risks)

Scheduled: none new required for v1 of this phase (routines close-missed already exists).

Package: `maatwebsite/excel` (or PhpSpreadsheet) for `.xlsx` parse — aligns with architecture note in `01-architecture.md`.

---

## API (`/api/v1`)

| Area | Endpoints |
|---|---|
| Lookups | `/lookup-lists` index/update (HOD/admin) |
| Templates | `/programme-templates` CRUD + nested phases/items |
| Programmes | `/programmes` CRUD; `POST /programmes/{id}/generate-tasks`; `GET /programmes/{id}/readiness` |
| Registers | `/risks`, `/commitments`, `/reviews` CRUD scoped by programme/department |
| Import | `POST /imports`, `POST /imports/{id}/preview`, `POST /imports/{id}/commit` |

Each: Form Request, Resource, Policy, feature test. OpenAPI updated.

### Permission sketch
- Staff: read programmes/tasks in department; update assigned checklist items; confirm `to_verify`; read/update own register rows where owner  
- HOD: department programmes/templates/registers; generate tasks; run import for department  
- Executive/HR: read org programmes/readiness  
- Admin: full + cross-department import  

---

## Frontend screens

- `/programmes` — list (phase, days-to-go, RAG); detail with phase tabs + checklist filters  
- `/programme-templates` — editor (phases, windows, items, offset preview)  
- `/registers` — tabs Risks / Commitments / Reviews with completeness flags  
- `/imports` — upload → map → preview problems → commit  
- Nav: Programmes, Registers; Import under Admin/HOD  

---

## Implementation order

1. Migrations + models (lookups, templates, programmes, task alter, readiness_targets, registers, import_jobs)  
2. Lookups + programme templates API  
3. Programmes + task generation / date recalc  
4. Readiness service + endpoint  
5. Registers API  
6. Import pipeline (xlsx first, Planner CSV second)  
7. Web UI + nav  
8. Feature tests, OpenAPI, README, decisions.md  

---

## Acceptance

- Create Events-like template → programme with start date → tasks have due = start + offset  
- Change programme start → open items move; Done fixed; extended items keep approved due  
- Readiness matches Done/(due-to-date excluding N/A) and RAG thresholds  
- Incomplete Red/Amber risk flagged  
- Import same workbook twice → no duplicate refs; past-due unconfirmed → `to_verify`  
- Permission matrix: staff cannot edit another department’s programme  

---

## Open decisions (defaults if approved as-is)

| Topic | Default |
|---|---|
| Owner role storage | String matching Spatie role name / lookup option key (same as schedule templates) |
| Areas | String keys from `lookup_lists` (`areas`), not a separate `areas` table |
| Goal link on generated tasks | Nullable; import flags missing goal as problem, does not block commit |
| Import file types | `.xlsx` primary; `.csv` accepted for Planner-style flat exports |
| Assignment queue | Filter `assignee_id IS NULL` on programme tasks in UI + tasks index |
