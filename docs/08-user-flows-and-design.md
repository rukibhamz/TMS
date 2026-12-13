# 08. User flows and design flow

## User flows

### Flow A: Staff weekly cycle
1. Sign in with Microsoft and land on My Dashboard (KPI, tasks due, today's schedule).
2. Open My Goals and check the individual goals linked to department goals.
3. Create or open a task linked to a goal and set its due date.
4. Plan the week: add schedule items to the calendar and link them to tasks.
5. During the week: update task status, mark schedule items done, add notes.
6. Complete a task: attach evidence (upload file, add note) and mark it Done. The system records the completion time and flags on-time or late.
7. If a due date will be missed: request an extension with a reason. The HOD approves or rejects and the staff member is notified.
8. At cycle end: open My Appraisal, review scores and summary, then Acknowledge or Dispute with a comment.

### Flow B: HOD
1. The dashboard shows pending approvals (extensions, evidence, appraisals), overdue tasks and team KPI.
2. Assign tasks to staff against department goals.
3. Review the evidence queue: open the file, then Verify or Return with a comment.
4. Decide extension requests.
5. During a cycle: open Appraisals, score each staff member per criterion, add a summary and Submit.
6. Review team ranking and drivers; use the chatbot for questions.

### Flow C: Executive / Management
1. Open the Organization Dashboard: KPI by department, goal progress, trend.
2. Drill down to a department, then to staff (if permitted).
3. Ask the chatbot a question, read the explanation and open the linked dashboard view to verify it.
4. Export a report as PDF or CSV.

### Flow D: HR and Admin
1. Admin: create or sync users, assign departments, roles and managers, create periods.
2. HR: set KPI weights and appraisal criteria for the period, open the appraisal cycle, monitor completion, resolve disputes and finalize.
3. Close the period: KPI snapshots are frozen and goals become read-only.

### Flow E: Chatbot query (system)
1. The user sends a question. The backend authenticates and loads the caller's role and department.
2. The model chooses tools; the backend validates arguments and checks permissions on every tool call.
3. Tools return metrics and drivers; the model writes the explanation.
4. The response is returned with figures and links, and the exchange is logged.

### Flow F: Programme setup
1. The department head or admin opens Programmes, chooses New programme and picks a template (for example Event).
2. They enter name, location, tier and dates. If the date is not set, the programme is saved as 'Date to be set'.
3. The system generates every phase and task from the template (due date = start + offset) and lists unassigned items in an assignment queue.
4. The head assigns owner roles and named people where needed.
5. The programme appears on the operational dashboard with readiness, target and RAG.
6. If the date moves, the head changes it once and open items are recalculated.

### Flow G: Department daily and weekly rhythm
1. Staff open Routines and tick the day's checks as they are done.
2. Staff update task statuses; items marked To verify are confirmed as Done, In progress, Not started or N/A.
3. Risks, commitments and reviews are updated as they arise; the system flags missing owners or deadlines.
4. Friday: the scorecard form opens with auto-measured values filled in; staff or the HOD enter the remaining percentages and flag any serious preventable failure.
5. Weekly review: the head and operations head read the operational dashboard and drill into any Red programme.

### Flow H: Import an existing workbook
1. An admin or head uploads a Planner export or department workbook.
2. The tool maps columns, shows a preview and lists problems (no assignee, no goal link, phase or area in free text).
3. After approval the data loads. Past-due unconfirmed items load as To verify and their owners are asked to confirm them.

## Design flow

Principles: clear over clever; management screens dense but scannable, staff screens fast and task-focused; always show the why behind a number; plain language; consistent status colors (green on track, amber at risk, red late) paired with icons and text, never color alone.

Navigation (left sidebar, collapsible on mobile): Dashboard, Goals, Tasks, Schedule, Evidence, Appraisals, Reports, Ask (chatbot), Admin (role-gated). Top bar: period selector, notifications, profile.

### Screens
1. Sign in: a single 'Sign in with Microsoft' button.
2. My Dashboard: KPI card with breakdown, goal progress bars, tasks due this week, today's schedule, notifications.
3. Goals: tree view (organization, department, individual) with progress; goal detail drawer with linked tasks.
4. Tasks: table and board views, filters (status, priority, goal, due date); task drawer with event timeline, evidence and an extension request button.
5. Schedule: week calendar with drag-to-create blocks; side panel to link a task and mark done.
6. Evidence: list per task with upload dropzone and status chips; HOD review view with preview and Verify or Return.
7. Appraisals: staff view of own results, HOD scoring form (criteria with 1 to 5 scale and comments), HR cycle management.
8. Department Dashboard: KPI, ranking table with workload context, late and overdue trend chart, approvals queue.
9. Organization Dashboard: department comparison chart, KPI trend, goal progress, bottlenecks.
10. Ask panel: chat interface with suggested questions, answers showing figures, 'view in dashboard' links, and a note that answers explain data and are not decisions.
11. Admin: users, departments, periods, KPI weights, workflow settings, audit log viewer.

### Additional screens
- Programmes: list with phase, days to go and readiness RAG; programme detail with phase tabs and a checklist filterable by phase, owner role, area and status.
- Operational dashboard (workbook style): tiles, readiness table with RAG, follow-through table and operating discipline table, read-only, with an as-of time and drill-through from every figure.
- Chart dashboard and chart builder: saved charts on a grid; builder with measure, grouping, filter and chart type pickers and a live preview.
- Routines: today's and this week's checks with tick boxes and who completed them.
- Registers: tabs for risks, commitments and reviews with flags for missing owner, mitigation or deadline.
- Scorecard entry: weekly form per role with auto-filled measures, manual entries and a serious-failure flag.
- Template editor: phases, windows, items and offsets, with a preview of generated dates for a sample programme date.
- Import wizard: upload, map columns, preview, fix problems, load.

States every screen needs: loading skeletons, empty states with a next action, error states, permission denied, insufficient data.

Design tokens: set from the organization's brand colors and logo. Default to a neutral palette with one accent color, an 8 px spacing grid, system font stack or Inter, a 12-column responsive grid, light mode first. Build with shadcn/ui and a single theme file so a rebrand is a one-file change.
