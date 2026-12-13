# Phase 2 implementation plan — Goals, tasks, schedules

Status: **implemented** — API + web UI shipped; 26 API tests passing.

Scope: goals + roll-up, tasks + baseline due dates + extensions + events, schedules + schedule templates, in-app notifications, thin workflow for extensions.  
Out of scope: evidence/SharePoint, appraisals, KPI snapshots, programmes, dashboards, chatbot (later phases). Routines already shipped early.

---

## Deliverables

1. **Goals** (org → department → individual), period-scoped, weighted progress roll-up, closed periods read-only, HOD progress override with reason  
2. **Tasks** linked to a goal, immutable `baseline_due_date`, completion + late flags, `task_events` on every change  
3. **Extension requests** (HOD approve/reject) updating `due_date` only through approval; notify requester  
4. **Schedule items** (week planning) + **schedule templates** / **output_targets** per role; generate week from template  
5. **Notifications** table + API (list, mark read); emit on assignment, extension decision, approaching/missed due (scheduled job)  
6. **Workflow engine (minimal)** enough for extension approvals (`/approvals` inbox) — definitions seeded for extensions; evidence/appraisal hooks later  
7. **Web UI**: Goals, Tasks, Schedule, Approvals/Notifications in shell nav  

---

## Data model (migrations)

| Table | Notes |
|---|---|
| `goals` | level, parent_goal_id, period_id, department_id, owner_user_id, title, description, target_value (decimal), unit, current_value (decimal), weight (decimal), status, progress_override (decimal nullable), progress_override_reason, soft deletes |
| `tasks` | goal_id, assignee_id, created_by, title, description, priority, status (`not_started`,`in_progress`,`blocked`,`done`), start_date, baseline_due_date, due_date, completed_at, estimated_hours (decimal); no programme fields yet |
| `task_events` | task_id, actor_id, type, old_value json, new_value json |
| `extension_requests` | task_id, requested_by, old_due_date, new_due_date, reason, workflow_instance_id nullable, status (`pending`,`approved`,`rejected`) |
| `schedule_items` | user_id, date, start_time, end_time, task_id nullable, description, status, notes |
| `schedule_templates` | role (string matching Spatie role name for v1), day_of_week, start_time, end_time, activity, expected_output |
| `output_targets` | role, day_of_week, metric_key, target (decimal) |
| `notifications` | user_id, type, payload json, read_at |
| `workflow_definitions` | key, name, config json |
| `workflow_instances` | definition_id, subject_type, subject_id, status |
| `workflow_steps` | instance_id, step_key, assignee_rule, status, acted_by, acted_at, comment |
| `workflow_actions` | step_id, actor_id, action, comment |

Decimals for weights/scores/hours — never floats.

---

## Domain services

- `GoalProgressService` — compute child-weighted roll-up; apply/clear HOD override with reason  
- `TaskService` — create (sets baseline=due), update (records events; **forbids** direct due_date change), complete (sets completed_at; late / late_extension_approved helpers)  
- `ExtensionRequestService` — request → workflow instance → approve (set due_date, event, notify) / reject  
- `ScheduleService` — CRUD items; `generateWeekFromTemplate(user, weekStart)`  
- `NotificationService` — create + mark read  
- `WorkflowService` — start instance, act on step (approve/reject)  

Scheduled: `tasks:notify-due` (approaching within N days + missed).

---

## API (`/api/v1`)

| Area | Endpoints |
|---|---|
| Goals | CRUD + `GET/PATCH /goals/{id}/progress` |
| Tasks | CRUD + `POST /tasks/{id}/complete` + `GET /tasks/{id}/events` + `POST /tasks/{id}/extension-requests` |
| Extensions | via task nested + `GET /approvals`, `POST /approvals/{id}/act` |
| Schedule | `/schedule-items` CRUD; `POST /schedule-items/generate-week` |
| Templates | `/schedule-templates`, `/output-targets` (admin/HOD) |
| Notifications | `GET /notifications`, `POST /notifications/{id}/read`, `POST /notifications/read-all` |

Each: Form Request, Resource, Policy, feature test. OpenAPI updated.

### Permission sketch
- Staff: own goals/tasks/schedule; request extensions; read notifications  
- HOD: department goals/tasks/schedules; approve extensions; override goal progress  
- Executive/HR: read org/department goals; HR may manage org goals  
- Admin: full  
- Closed period: no goal/task writes  

---

## Frontend screens

- `/goals` — tree by level; detail drawer; progress bars  
- `/tasks` — table + filters; drawer with events + complete + request extension  
- `/schedule` — week calendar; generate from template; mark done  
- Top bar: notifications bell (wire stub)  
- `/approvals` — HOD inbox for extensions  
- Nav: enable Goals, Tasks, Schedule (currently hidden/absent)  

---

## Tests (definition of done for Phase 2)

1. Baseline due date immutable; due date only changes via approved extension  
2. Completing after baseline → late; after baseline but ≤ approved extension → late_extension_approved  
3. Goal roll-up matches weighted children; override requires reason  
4. Closed period rejects writes  
5. Staff cannot approve own/other-dept extension; HOD can approve department  
6. Schedule generate-week creates items from template without duplicates for same week  
7. Permission matrix smoke for goals/tasks/schedule/approvals  
8. Staff + HOD can complete Flow A steps 2–7 and Flow B steps 2+4 in feature tests (no evidence yet)  

---

## Implementation order (after approval)

1. Migrations + models + factories  
2. Workflow minimal + notifications  
3. Goals API + progress service + tests  
4. Tasks + events + complete + extensions + tests  
5. Schedule templates + items + generate-week + tests  
6. Due-date notifier command  
7. OpenAPI + web screens + nav  
8. Full `php artisan test` + web lint  

---

## Explicitly not building

Evidence uploads, appraisals, KPI, programmes, chart dashboards, chatbot, finance.

---

## Approval checklist

- [x] Proceed with Phase 2 as scoped above  
- [x] Schedule templates use Spatie **role name string** (same pattern as routines) until lookup_lists exist  
- [x] Extension workflow: single HOD step (v1)  
- [x] Approaching-due window default **3 working days** (configurable later)
