# 04. Programmes, templates, readiness, routines, registers and import (4.12 to 4.15, 4.18)

## 4.12 Programmes and templates
- A programme is a bounded body of work owned by a department: an event, a campaign, a project or a recurring cycle. It has a type, name, location, tier, start and end dates and a status.
- A programme template defines phases and checklist items. Each phase has a name, a window relative to the programme date (for example, months 12 to 10 before) and a day band (the weekday the department works that phase). Each checklist item has a reference, title, phase, area, owner role and an offset in days from the programme start.
- Creating a programme from a template generates its tasks. Due date = start date + offset. Changing the programme date recalculates every open item that has no approved extension; Done items never move.
- Ownership is by role first (for example Head of Events or Assistant Head). A named assignee can be added later, and unassigned items appear in an assignment queue.
- Phase, area, owner role and reference are structured fields on the task, not free text, and each task can link to a goal.
- A programme whose date is not yet set stays in 'Date to be set' with no generated due dates.
- Task statuses: Not started, In progress, Done, To verify, N/A. 'To verify' marks imported items whose due date had already passed and whose completion is unconfirmed; they stay out of readiness until confirmed.

## 4.13 Readiness and RAG
- Readiness = Done items divided by items due to date, excluding N/A.
- The target rises with proximity: 80% beyond 60 days, 85% inside 60, 90% inside 30, 95% inside 14, 98% inside 7. Thresholds are configurable per department (readiness_targets).
- RAG: Green at or above target; Amber up to 10 points below; Red more than 10 points below; 'To verify' while any item is unconfirmed.
- Phase today and day band are derived from days to go (or days since) using the template windows.
- Per programme the system also counts overdue items (due date passed, status Not started or In progress) and items to verify.

## 4.14 Routines
- Departments define routine checks by frequency (daily, weekly, monthly, working_days), time or day, check text and owner role (one role or both). Optional named assignee.
- Pattern (adapted from OpenProject meeting series, not WP cloning): a **template** never becomes Done; each calendar occurrence is a **routine_check** row (`occurrence_on` + status). Completing today saves history and does not remove the definition.
- Daily: after Done, the same check appears again tomorrow as a new pending occurrence; past rows stay queryable as history. Missed occurrences are closed overnight as `missed`.
- Weekly / monthly: same occurrence model; period start is the week Monday or first working day of the month. Completing a weekly check does not wipe daily history.
- Staff UI: Today list + History. Completion rates feed the 'routine checks ticked' measure on dashboards and scorecards.
- Detail: `docs/plans/openproject-adaptation.md`.

## 4.15 Registers: risks, commitments, reviews
- Risk register: risk or issue, programme, area, rating (Red, Amber, Green), owner, mitigation, deadline, trigger, escalation route and status. Every Red or Amber risk must have owner, mitigation, deadline, trigger and escalation route within one working day; gaps are flagged.
- Commitments (Outcome Ledger): one row per commitment with outcome type, counterparty, owner, next action, deadline, status, pathway stage, proof links (data, testimony, artefact, story) and a system record reference.
- Follow-through reviews: 90, 180 and 365 days after a programme, each with a due date, the question to answer, a decision (for example Waived), date held, outcome summary and proof filed.
- Dropdown lists (statuses, outcome types, ratings, waiver reasons) are configurable per department (lookup_lists), not hard-coded.

## 4.18 Import
- An import tool for Planner exports and department workbooks (Excel) maps columns to fields, shows a preview and flags problems (no assignee, no goal link, phase or area held in free text) before loading.
- Imports are repeatable without creating duplicates (matched on task or reference ID).
- Imported items already past due with no confirmation load as To verify.
- Prefer the Excel checklist as the import source: it already has Area, Owner and Offset days as columns, whereas the Planner export holds phase, area and owner role in free-text notes for only a small share of tasks.

## Sample data facts (for tests and import)
- Planner export: 1,274 tasks across 13 events, 98 per event; all Not started, Medium priority, unassigned, none linked to a goal.
- Events workbook: Checklist sheet of 1,274 items with day offsets; 172 items To verify; dashboard showed 18 overdue items as of 1 December 2026.
- Do not commit real personal data (emails) from the samples to the repo.
