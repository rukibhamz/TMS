# 05. KPI and scorecards

Every role has a scorecard, configured by HR and the department head (not fixed in code), reviewed weekly and rolled up per period. Two scoring styles are supported. All standards below come from the sample data and must be confirmed with HR and management.

## Weighted points (example: Staff Writer, weekly)
Nine areas whose weights add up to 100.

| Area | Weight | Weekly standard | How measured |
|---|---|---|---|
| Original editorial output | 25 | 15 web pieces plus one magazine piece, on the daily pattern 3, 4, 4, 3, 1 | Auto: pieces filed |
| Deadline performance | 15 | Drafts, interviews and research milestones on time | Auto: on-time rate |
| Accuracy and source quality | 20 | Material claims sourced; no invented quotes or statistics | Assessed by the editor |
| Analytical depth | 10 | At least one piece with real analysis | Assessed by the editor |
| Interview and source development | 10 | At least one interview or source engagement | Auto: contact log |
| Beat development | 5 | New credible sources added | Auto: beat log |
| Repurposing inputs | 5 | Quotes, data and angles supplied for priority pieces | Checklist |
| Corrections and professionalism | 5 | Corrections answered the same working day | Auto |
| Professional development | 5 | One documented learning activity | Entered, with evidence |

## Target attainment (example: Head of Events and Assistant Head, weekly)
Each KPI has a target, for example milestones on time 90%, VIP and speaker actions 95%, readiness (stage-adjusted) 90%, Red and Amber risks with action 100%, tracker accuracy 98%, tasks on time 95%, critical tasks overdue without escalation 0. Score = share of KPIs meeting target. RAG: Green 90% or more, Amber 75 to 89%, Red below 75% or any serious preventable failure flagged that week.

## Measure sources
Each measure is auto (computed from system data), entered (a percentage keyed on Friday) or assessed (scored by the HOD or editor). Every figure shows its source, and assessed or entered figures can carry an evidence link.

## Period, department and organization KPI
- Period KPI: the average of the weekly scorecard scores in the period, blended with the HOD appraisal using configurable weights. Default: 60% scorecard, 40% appraisal (to be confirmed with HR).
- Department KPI: headcount-weighted mean of its staff KPIs, blended with department goal progress and programme readiness.
- Organization KPI: weighted mean of department KPIs and organizational goal progress.
- All weights live in configuration tables (kpi_configs, scorecard_measures), not in code.

## Rules to confirm
Whether approved extensions count as on time or late; whether tasks are weighted by priority or counted equally; how shared tasks are credited; the minimum activity before a score is shown (otherwise 'insufficient data'); how leave is handled; who may edit scorecard definitions; whether weekly scores are visible to peers.
