# OpenProject review → TMS adaptation

Reviewed: [opf/openproject](https://github.com/opf/openproject) (Ruby/Rails + Angular, ~18k stars) and product docs (meetings, activity/journals, scheduling). Date: 2026-12-11.

## Verdict

**Do not fork or adopt OpenProject as the product.** It is a full project-management suite (work packages, Gantt, boards, wiki, budgets). TMS is a performance & workflow platform (goals → evidence → appraisal → KPI → department programmes). Stacks differ (Rails vs Laravel/Next).

**Do adopt a few of its patterns**, especially the **series / template / occurrence** model OpenProject already uses for recurring *meetings* (and still lacks for work packages).

## What OpenProject does well (relevant bits)

| Pattern | OpenProject | TMS mapping |
|---|---|---|
| Polymorphic “work item” | Work package + type/status | Goals, tasks, programme checklist items (already in PRD) |
| Change history | Journals (snapshot + activity tab) | `task_events` + `audit_logs` (keep; do not port Ruby journals) |
| Recurrence done right | **Meeting series**: template + planned/open **occurrences**; past stays; next opens from template | **Routines** (and optionally schedule templates) |
| Recurrence missing | Work packages: not native; Enterprise roadmap ~2027 Q2; community workarounds clone WPs or cron→API | TMS should **own** daily/weekly routines natively — this is a product advantage |
| Scheduling modes | Manual vs automatic dates from predecessors | Programme offsets (`start + offset`); baseline due dates immutable |
| Role / project scopes | Project membership + permissions | Department + Spatie roles + policies |

## Daily recurring tasks (your requirement)

Requirement: complete a daily item → **save that day’s completion** → **same definition appears again tomorrow** → **history of completions** remains.

OpenProject’s closest model is recurring meetings, not tasks:

```
Series (definition)  →  Template  →  Occurrence (one calendar slot)
                                      ├─ open / editable
                                      └─ closed / historic
```

TMS already sketches this in `02` / `04` as `routine_templates` + `routine_checks`. Clarify behaviour (the PRD line “daily and weekly ticks reset on Monday” is wrong for true daily recurrence).

### Adopted model

**Definition never flips to Done.** Completing today closes *today’s occurrence only*.

```
routine_templates          # stable definition
  id, department_id, frequency (daily|weekly|monthly|working_days),
  when_text, check_text, owner_role_id, assignee_user_id nullable,
  active, timezone / working calendar flags

routine_checks             # one row per occurrence (the history)
  id, template_id, occurrence_on (date),
  status (pending|done|skipped|missed),
  done_by, done_at, note nullable,
  unique (template_id, occurrence_on [, assignee_user_id if per-person])
```

### Behaviour

1. **Today’s list** = for each active daily template due today, ensure a `routine_checks` row for `occurrence_on = today` (create on first view or by a nightly job). Show pending + done for today.
2. **Tick Done** → set that row `status=done`, `done_by`, `done_at`. Do **not** mutate the template.
3. **Tomorrow** → new row for tomorrow’s date appears (pending). Yesterday’s row stays in history.
4. **History** → filter `routine_checks` by template and date range (streak, miss rate, completion %).
5. **Missed** → if still pending after end of day (scheduled job at local midnight / start of next working day), mark `missed` (feeds scorecard “routine checks ticked”).
6. **Weekly / monthly** → same pattern; `occurrence_on` is the period start (week Monday or month first working day). Weekly does **not** wipe daily history.

### UI (Flow G refinement)

- **Routines → Today**: tick boxes for today’s occurrences.
- **History** drawer/tab: calendar or table of past checks for a template or person.
- HOD team view: who completed today’s routines; who missed yesterday.

### API sketch (Phase 3)

- `GET /routine-checks?date=YYYY-MM-DD` — today’s (or chosen day’s) list for the caller / department
- `POST /routine-checks/{id}/complete` — body optional note
- `POST /routine-checks/{id}/skip`
- `GET /routine-templates/{id}/history?from=&to=`
- Nightly: `routines:close-missed`, `routines:ensure-occurrences`

### Metrics

Same metrics layer: `routine_completion_rate(period)` = done / (done + missed) for expected occurrences. Dashboard widgets and chatbot tools call this once.

## What not to copy from OpenProject

- Full work-package / Gantt / board product surface
- Ruby journal snapshot tables (use existing `task_events` for task field changes)
- Cloning a new “task” every day as the primary design (creates noise; use occurrence rows)
- External cron microservice that creates tasks via API (only a fallback if we delayed native routines)

## Phase placement

- Data model + services + Today/History UI: **Phase 3** (programmes & operations), alongside existing routines in `04`
- Can ship a thin “daily routines” slice earlier if product wants it before Events templates — prefer keeping Phase 1–2 clean unless asked

## Decisions (2026-12-11)

1. **Per person** — unique `(template_id, occurrence_on, user_id)`. If template has `assignee_user_id`, only that user; else every active user in the department with `owner_role`.
2. **Working days** — `frequency=daily` means Monday–Friday (no holiday calendar in this slice). Use `frequency=calendar_daily` later if every calendar day is needed.
3. **Thin slice now** — templates CRUD (admin/HOD), Today list, complete/skip, History, `routines:close-missed` command. Full programme/registers stay Phase 3.

## Still open

- Can staff add a personal daily routine, or only department-defined templates? (v1: department-defined only)
