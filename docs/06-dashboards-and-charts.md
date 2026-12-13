# 06. Dashboards and charts (4.8, 4.16, 4.17)

Two dashboard styles read from the same metrics layer, so every number agrees across both and with the chatbot. Never duplicate a formula.

## Chart dashboards (analysis)
- Employee: KPI and breakdown, goal progress, task status, on-time trend, overdue items, evidence status, appraisal status, weekly scorecard trend.
- Department (HOD): department KPI, staff ranking with context (workload, task count), late and overdue trend, goal progress, evidence backlog, pending approvals.
- Organization (Executive): KPI by department, organizational goal progress, trends over periods, bottleneck list.
- Filters: period, department, programme, employee. Export to CSV and PDF.

## 4.16 Operational dashboards (workbook style)
- One per department, read-only, with an as-of timestamp, reviewed weekly by the department head and operations head.
- Configured from widgets: KPI tiles with thresholds, RAG tables with one row per programme, register summaries, discipline tables (measure, value, target, status) and charts.
- Every figure is a defined metric from the metrics layer, never a typed number, and drills through to the filtered list behind it.
- Reference layout (Events dashboard):
  1. Tiles: programmes inside 90 days, inside 30 days, overdue items, items to verify, open Red risks, commitments overdue, reviews overdue, reviews due in 30 days.
  2. Readiness table for programmes not yet held: event date, days to go, phase today, day band, items due, done, readiness, target, RAG, overdue, to verify.
  3. Follow-through table for the 12 months after each programme: days since, phase today, next review and due date, reviews overdue, commitments open and overdue, proof items filed.
  4. Operating discipline table: weekly scorecard scores against 90%, routine checks ticked against 100%, risks and commitments missing owner or deadline against 0.
- A dashboard can be copied to another department and its metrics and thresholds changed, so other departments get the same pattern without code.

## 4.17 Chart builder and chart catalogue
- Any metric can be charted: the user picks a measure, a grouping (department, person, programme, phase, area, month), filters and a chart type (bar, line, stacked bar, area, scatter, table, Gantt), then saves the chart to a dashboard.
- Standard charts for every department: late and overdue items by programme; items due by month; phase progress by programme (stacked by status); readiness against the stepped target line; workload by owner role and by person; items by area; a timeline of programmes with phase bands and review dates; weekly scorecard trend with RAG bands; routine completion rate; risks by rating; commitments by status and outcome type; KPI by department and over periods.
- Staff writer charts: daily output against the 3, 4, 4, 3, 1 pattern; scorecard points earned versus weight; weekly score trend; on-time rate trend; planned versus done by time block.
- Every chart has a data table view and exports to CSV or PNG.
- Implementation hint: Recharts for standard charts; custom SVG for the Gantt and heatmaps. Charts read from /charts/query, which returns chart-ready series from the metrics layer.
