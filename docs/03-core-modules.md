# 03. Core modules (4.1 to 4.7, 4.10, 4.11)

## 4.1 Authentication and organization
- Sign in with Microsoft Entra ID (OIDC). No local passwords.
- First sign-in creates the user from Entra claims (object ID, name, email). Admin assigns department, role and manager, or an import maps them from Entra group membership.
- Departments form a tree (department with optional parent). Each has one HOD.
- Deactivated Entra users lose access immediately and keep their historical records.

## 4.2 Goals
- Three levels: organizational, departmental, individual. Each goal links to a parent goal one level up.
- Fields: title, description, period, owner, target value and unit (or milestones), weight, status, progress.
- Progress rolls up: individual goals feed the department goal, which feeds the organizational goal, weighted by goal weight. A manual override by the HOD requires a reason.
- Goals belong to a period (quarter or year). Closed periods are read-only.

## 4.3 Tasks
- A task belongs to a goal (required) and has one assignee. It is created by the assignee or the HOD.
- Fields: title, description, priority, status (Not started, In progress, Blocked, Done; programme tasks also To verify and N/A), start date, due date, baseline due date, estimated hours, completion date.
- The baseline due date is set at creation and never changes. Changing the due date afterwards requires an extension request approved by the HOD; old and new dates and the reason are stored.
- Completion records the timestamp. A task is late when completed after the baseline due date. It is flagged 'late, extension approved' when completed after the baseline but within the approved date.
- Every change is stored as a task event (who, what, old value, new value, when).

## 4.4 Work schedules
- Staff plan their week as schedule items: date, time block, optional linked task, description.
- Staff mark items done and add notes. Unplanned work can be logged as an item without a task.
- HODs see the team schedule in a week view.
- Schedule templates per role define the recurring weekly time blocks (activity and expected output) and daily output targets, for example 3, 4, 4, 3 and 1 web pieces from Monday to Friday. A staff member's week is generated from the template and edited from there.
- Output logged against schedule items is compared with the targets in charts and scorecards.

## 4.5 Evidence
- Staff upload files (PDF, images, Office files; limit configurable, default 20 MB) to a task, schedule item or goal, with a short note.
- Files are stored in a SharePoint document library through Microsoft Graph, behind the storage driver. The database keeps only metadata and the SharePoint item ID. Files over 4 MB use Graph upload sessions.
- Files are virus-scanned before upload and downloaded only through the platform, which checks permission and then streams the file or returns a short-lived link. Users do not get direct SharePoint access.
- The HOD verifies or returns each item. Statuses: Pending, Verified, Returned.
- Evidence compliance (share of completed tasks with verified evidence) feeds KPI.

## 4.6 Appraisal
- HR creates an appraisal cycle for a period and defines criteria and weights.
- The HOD scores each staff member per criterion (scale 1 to 5), with a required comment for scores of 1, 2 and 5, and writes a summary.
- Workflow: Draft, Submitted (HOD), Acknowledged or Disputed (staff), Finalized (HR). A disputed appraisal goes to HR for review.
- The finalized score feeds the individual KPI. Staff see their own appraisal, HODs see their department, HR sees all.

## 4.7 KPI
- KPI is computed per employee, department and organization for each period and stored as a snapshot, so past results never change when rules change.
- Defaults and scorecards are in 05. Weights are configurable by HR per period.
- Every KPI view shows the breakdown, not only the final number.

## 4.10 Notifications and audit
- In-app and email notifications: assignment, approaching and missed due dates, extension decisions, evidence returned, appraisal events, cycle deadlines.
- Append-only audit log for logins, permission denials, appraisal views and edits, evidence downloads, KPI configuration changes and chatbot queries on individuals.

## 4.11 Workflow engine (shared)
- One generic engine: a definition has ordered steps, each with an approver rule (role, HOD of a department, specific user), allowed actions (approve, reject, return) and optional conditions.
- v1 uses it for extension requests, evidence verification and appraisal acknowledgement.
- Phase 2 finance requests are configured on it (amount thresholds, multi-step approval, attachments).
