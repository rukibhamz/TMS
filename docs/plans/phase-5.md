# Phase 5 implementation plan — Dashboards and charts

Status: **implemented** — MetricsService + dashboards/charts API + Recharts UI; DashboardsPhase5Test green.

Scope: shared metrics layer; chart dashboards (employee / department / organization); operational (workbook-style) department dashboard; chart catalogue query + saved charts; CSV export.  
Already shipped: Phases 1–4 data that feeds metrics (tasks, programmes/readiness, scorecards, KPI, routines, evidence, registers).  
Out of scope: chatbot (Phase 6), PDF/PNG export polish (CSV first), full Gantt SVG (timeline table + simple bar ok).

Defaults:
- One `MetricsService` owns formulas — dashboards and charts never duplicate them.
- Recharts for bar/line/area/stacked; table view always available.
- Operational dashboard seeded for Events-style widgets; copyable via API.
- Filters: period_id, department_id, programme_id, user_id where relevant.

---

## Deliverables

1. **Metrics layer** — named metrics returning scalar/series/table payloads  
2. **dashboards + dashboard_widgets** — layout JSON + widget configs  
3. **saved_charts** — owner, definition JSON, optional dashboard_id  
4. **APIs** — `/dashboards`, `/dashboards/{id}/data`, `/charts`, `POST /charts/query`, CSV export  
5. **Web UI** — `/dashboard` enhanced summary; `/dashboards` operational; `/dashboards/charts` analysis + builder  
6. **Tests + OpenAPI + docs**

---

## Metrics (v1 catalogue)

| metric_key | Returns |
|---|---|
| `kpi_user` / `kpi_department` / `kpi_organization` | Score + breakdown from snapshots or live |
| `goal_progress` | Series by goal level |
| `tasks_by_status` | Counts |
| `tasks_on_time_trend` | Weekly on-time rate |
| `overdue_tasks` | Count + list |
| `evidence_by_status` | Counts |
| `scorecard_weekly_trend` | Score/RAG over weeks |
| `programmes_inside_days` | Tile: count inside N days |
| `programme_overdue_items` | Tile |
| `programme_to_verify` | Tile |
| `open_red_risks` | Tile |
| `commitments_overdue` | Tile |
| `reviews_overdue` / `reviews_due_30` | Tile |
| `programme_readiness_table` | RAG table rows |
| `operating_discipline` | Scorecard/routines/risks completeness |
| `risks_by_rating` | Series |
| `routine_completion_rate` | Series/scalar |

---

## Implementation order

1. Migrations + models  
2. MetricsService  
3. Dashboard/Chart APIs + seeder  
4. Web UI (Recharts)  
5. Tests + docs  

---

## Acceptance

- Operational dashboard shows as-of time and live tiles/tables for a department  
- Chart query returns series for `tasks_by_status` and `scorecard_weekly_trend`  
- Saved chart appears on a dashboard  
- Metrics match underlying services (readiness %, evidence counts) in feature tests  
