# 00. Overview, scope and how to use these docs

Performance & Workflow Platform. Split from PRD Draft v2 (8 December 2026) into module files for Cursor. Read this file first, then only the files for the phase you are building.

## Purpose
One internal platform where the organization sets goals, staff plan their work and upload evidence, HODs appraise performance, and management sees performance by employee, department and organization. A chatbot lets management ask questions about performance. A finance requests and approvals module follows in a later phase.

Why custom instead of Planner + Power BI: Planner cannot hold goal cascades, baseline due dates, evidence, appraisals or KPI scoring. This platform owns that data. Power BI can still read the database later.

Departmental operating models: each department already runs on a workbook (checklist generated from a template, routines, risk and commitment registers, weekly scorecard, dashboard). The platform turns that pattern into configuration so every department gets the same structure without custom code, plus chart dashboards and a chart builder over the same data.

## Success measures
- At least 90% of staff log work or evidence weekly within two months of launch.
- Appraisals for a cycle completed within five working days of cycle close.
- A manager can find out how a department is performing, and why, in under a minute.
- No cross-department data exposure in access-control tests.

## Roles
| Role | Can do |
|---|---|
| Staff | See own goals, tasks, schedule and KPI; upload evidence; request due-date extensions; acknowledge or dispute own appraisal |
| HOD | Everything for own department: assign tasks, verify evidence, approve extensions, appraise staff, view department dashboard |
| Executive / Management | Read organization and department dashboards; use the chatbot; set organizational goals |
| HR | Configure appraisal criteria and KPI weights; view appraisals across departments; run cycles |
| Admin (IT) | Manage users, departments, roles, periods and settings; view the audit log |
| Finance (Phase 2) | Process finance requests |

A user has one primary role plus a department. Permissions are enforced in the backend, never only in the UI.

## Scope
In scope (v1): Entra ID sign-in, org structure, goals (organization, department, individual), tasks with baseline due dates, extension requests and late-completion tracking, work schedules and schedule templates, evidence uploads (SharePoint) and HOD verification, role-based scorecards and appraisal cycles feeding KPI, department programmes with templates (events, campaigns, projects), readiness tracking, routines, risk, commitment and review registers, two dashboard styles (chart dashboards and workbook-style operational dashboards) with a chart builder, import from Planner exports and department workbooks, performance chatbot, notifications, audit log, CSV and PDF export.

Out of scope (v1): native mobile apps, payroll or HR system integration, Planner sync, the finance module (architecture must allow it), chatbot Q&A over uploaded documents.

## Build order (one developer with Cursor; adjust for team size)
| Phase | Weeks | Deliverables | Read |
|---|---|---|---|
| 0 Setup | 1 | Monorepo, CI, environments, Oracle server hardening, MySQL, Redis, Cloudflare, domains, Entra app registration, SharePoint site and Sites.Selected grant | 01 |
| 1 Foundation | 2 | Entra SSO, users, departments, roles and policies, periods, audit log, app shell and navigation | 01, 02, 03 (4.1, 4.10) |
| 2 Goals, tasks, schedules | 3 | Goals with roll-up, tasks with baseline dates, extension workflow, task events, schedules and schedule templates, notifications | 02, 03 |
| 3 Programmes, templates, import | 3 | Programme templates and task generation, readiness and RAG, routines, risk, commitment and review registers, Planner and workbook import; pilot with the Events department | 04 |
| 4 Evidence, scorecards, appraisal, KPI | 3 | Uploads to SharePoint through Graph, HOD verification, role-based scorecards, appraisal cycles, KPI config and snapshot jobs | 03, 05 |
| 5 Dashboards | 3 | Chart dashboards, operational dashboard builder, chart builder, exports | 06 |
| 6 Chatbot | 2 | Tool layer, chat UI, logging, guardrails, evaluation question set | 07 |
| 7 Hardening and launch | 2 | Security and access tests, UAT with two departments, backup restore test, training, go-live | 10 |
| 8 Finance module | later | Requests and approvals on the workflow engine | 03 (4.11) |

A phase is done when its tests pass, the permission matrix tests pass, and a staff user and a HOD user can complete that phase's flow in staging.

## Definition of done (whole project)
All flows in 08 work in staging; permission matrix tests pass for every role; KPI results match a hand-calculated sample; a backup restore has been tested; the audit log captures the events in 03 (4.10); a HOD and HR have signed off in UAT.

## Files
All under `/docs`: 00 overview | 01 architecture and hosting | 02 data model | 03 core modules | 04 programmes and operations | 05 scorecards and KPI | 06 dashboards and charts | 07 chatbot | 08 user flows and design | 09 API | 10 Cursor rules, prompts, open questions | decisions.md
