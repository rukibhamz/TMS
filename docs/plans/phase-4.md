# Phase 4 implementation plan — Evidence, scorecards, appraisal, KPI

Status: **implemented** — API + web UI shipped; Phase 4 feature tests green (evidence, scorecards, appraisals, KPI).

Scope: evidence uploads + HOD verify/return; role-based weekly scorecards; appraisal cycles; KPI configs + period snapshots.  
Already shipped: Phases 1–3, routines, activity reports, UI design system.  
Out of scope: chart dashboards / chart builder (Phase 5), chatbot (Phase 6), finance workflows (Phase 8).

---

## Deliverables

1. **Evidence** — polymorphic attach to task / schedule item / goal; metadata in DB; file via storage driver; HOD verify or return with note; statuses `pending` | `verified` | `returned`; notify on return  
2. **Storage driver** — Microsoft Graph → SharePoint when configured; **local disk fallback** when Graph/SharePoint env vars are empty (local/dev and tests); virus-scan hook stub (configurable, off by default in local)  
3. **Scorecards** — definitions per Spatie role (`weighted` or `target`); measures with `source_type` auto | entered | assessed; weekly entries (`week_ending`); auto measures from existing data where possible; RAG for target style; serious-failure flag  
4. **Appraisals** — HR cycle + criteria/weights; HOD draft → submit; staff acknowledge or dispute; HR finalize; scores 1–5 with required comments for 1, 2, 5; total as decimal  
5. **KPI** — `kpi_configs` weights; snapshot jobs for user / department / organization per period; breakdown in API (never score alone); default blend 60% scorecard avg + 40% appraisal (configurable)  
6. **Workflow hooks** — reuse engine for evidence verify/return and appraisal submit/acknowledge/dispute/finalize steps where useful; extend approvals inbox or dedicated queues  
7. **Web UI** — Evidence on task drawer + Evidence list; Scorecard entry (Friday form); Appraisals (staff/HOD/HR views); KPI breakdown pages; nav updates  
8. **Tests + OpenAPI + decisions** — feature tests for upload/verify, scorecard scoring, appraisal workflow, KPI snapshot immutability  

---

## Data model (migrations)

| Table | Notes |
|---|---|
| `evidence` | morph `attachable`, uploaded_by, file_name, storage_disk, storage_key, mime_type, size_bytes, sha256, note, status, verified_by, verified_at, return_reason; soft deletes optional |
| `scorecard_definitions` | role (string), scoring_style (`weighted`\|`target`), name, version, active |
| `scorecard_measures` | definition_id, name, weight (decimal nullable), target (decimal nullable), source_type, metric_key, sort_order |
| `scorecard_entries` | user_id, definition_id, week_ending (date), values (json), score (decimal), rag, serious_failure (bool), entered_by; unique (user_id, definition_id, week_ending) |
| `appraisal_cycles` | period_id, name, status, opens_on, closes_on |
| `appraisal_criteria` | cycle_id, name, description, weight (decimal) |
| `appraisals` | cycle_id, user_id, appraiser_id, status, total_score (decimal), summary, submitted_at, acknowledged_at, disputed_at, dispute_reason, finalized_at |
| `appraisal_scores` | appraisal_id, criterion_id, score (decimal 1–5), comment |
| `kpi_configs` | scope (`organization`\|`department`\|`role`), scope_id nullable, period_id, weights (json), effective_from |
| `kpi_snapshots` | entity_type, entity_id, period_id, metrics (json), score (decimal), computed_at; unique (entity_type, entity_id, period_id) |

Decimals for all weights/scores — never floats. Do not log evidence contents or appraisal comments.

---

## Domain services

- `EvidenceService` — store upload (hash, size check ≤ config, default 20 MB), attach, verify, return, signed download URL  
- `SharePointStorage` / `LocalEvidenceStorage` behind `EvidenceStorage` interface  
- `ScorecardService` — resolve definition for user role; compute auto measures; save entry; RAG for target style  
- `AppraisalService` — create drafts for cycle, submit, acknowledge, dispute, finalize + total  
- `KpiService` — resolve config; compute user/dept/org snapshot; scheduled `kpi:snapshot-period`  

Auto measure keys (v1, best-effort from existing data):

| metric_key | Source |
|---|---|
| `tasks_on_time_rate` | Completed tasks on/before baseline in week |
| `tasks_completed_count` | Completions in week |
| `routine_checks_ticked_rate` | Done / (done+missed) routine checks in week |
| `evidence_compliance_rate` | Done tasks with verified evidence / done tasks |
| `programme_readiness` | Avg readiness for user’s department programmes (HOD cards) |

Entered/assessed measures stay manual on the Friday form.

---

## API (`/api/v1`)

| Area | Endpoints |
|---|---|
| Evidence | `POST /evidence` (multipart), `GET /evidence`, `GET /evidence/{id}`, `GET /evidence/{id}/download-url`, `POST /evidence/{id}/verify`, `POST /evidence/{id}/return` |
| Scorecards | `GET/POST /scorecard-definitions`, measures nested or PATCH; `GET/POST/PATCH /scorecard-entries` |
| Appraisals | `CRUD /appraisal-cycles` (HR); `GET/POST /appraisals`; `POST …/submit\|acknowledge\|dispute\|finalize` |
| KPI | `GET /kpi/users/{id}`, `/kpi/departments/{id}`, `/kpi/organization`; `POST /kpi/snapshots/run` (HR/admin) |

Each: Form Request, Resource, Policy, feature test. OpenAPI updated.

### Permission sketch
- Staff: upload evidence on own attachables; view own scorecard entries; acknowledge/dispute own appraisal; view own KPI  
- HOD: verify/return department evidence; enter/assess scorecards for department; draft/submit appraisals; view department KPI  
- HR: manage cycles, criteria, KPI configs; finalize appraisals; view all  
- Admin: full  
- Closed period: no scorecard/appraisal/KPI writes for that period  

---

## Frontend screens

- Task detail / Evidence: upload dropzone, status chips, HOD verify/return  
- `/evidence` — filterable list (pending verification queue for HOD)  
- `/scorecards` — weekly form with auto-filled measures + manual fields  
- `/appraisals` — cycle list (HR); HOD scoring form; staff view/ack/dispute  
- `/kpi` — own / department / org breakdown cards  
- Nav: Evidence, Scorecards, Appraisals, KPI  

---

## Implementation order

1. Migrations + models + factories  
2. Evidence storage interface + local driver + API + UI  
3. Graph/SharePoint driver (when env present) + download URL  
4. Scorecard definitions/measures/entries + auto metrics + UI  
5. Appraisal cycles/workflow + UI  
6. KPI config + snapshot service/job + UI  
7. Notifications for evidence returned + appraisal events  
8. Feature tests, OpenAPI, README, decisions.md  

---

## Acceptance

- Staff uploads evidence to a task; HOD verifies; compliance measure moves  
- Weekly scorecard: auto fields populate; entered fields save; score/RAG stored as decimals  
- Appraisal: HOD submit → staff acknowledge → HR finalize; dispute path works  
- KPI snapshot for a period is immutable after compute; recomputing with new config does not alter past `computed_at` rows (new period or explicit re-run policy: **new snapshot only when none exists**, unless `force` by admin)  
- Without SharePoint env, local storage still passes all evidence tests  

---

## Open decisions (defaults if approved as-is)

| Topic | Default |
|---|---|
| File storage | SharePoint via Graph when configured; else local `storage/app/evidence` |
| Virus scan | Interface stub; no-op locally; wire later |
| Scorecard role key | Spatie role name string (same as schedule templates) |
| Period KPI blend | 60% avg weekly scorecard, 40% finalized appraisal |
| Approved extensions vs on-time | On-time if completed by approved `due_date`; late flag still uses baseline (existing TaskService lateness) |
| Evidence on programme tasks | Allowed (attachable = task) |
| Max upload | 20 MB |
