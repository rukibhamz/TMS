# 07. Performance chatbot (4.9)

- Available to HOD, Executive and HR. Natural-language questions such as 'Why did Finance's on-time rate drop in Q3?' or 'Show the top and bottom five performers in Operations.'
- The LLM (Claude API, tool calling) calls a fixed set of backend tools. It never writes SQL. Every tool applies the caller's permissions in backend code, not in the prompt.
- Answers include the figures, period and drivers, state data gaps, and link to the matching dashboard view. The bot explains and summarizes; it does not recommend discipline, promotion or pay.
- High versus low performer requests return the metric, the comparison group and context such as workload.
- All questions, tool calls and answers are logged; individual-level queries are marked in the audit log.
- Only metrics and IDs are sent to the model: no evidence files and no free-text appraisal comments in v1.

## Tools (each re-checks permissions)
- get_department_summary(department_id, period_id)
- get_staff_kpi(user_id, period_id)
- rank_staff(department_id, metric, period_id, order, limit)
- rank_departments(metric, period_id, order, limit)
- compare_periods(entity_type, entity_id, metric, period_a, period_b)
- get_kpi_drivers(entity_type, entity_id, period_id)
- list_overdue_tasks(entity_type, entity_id, period_id)
- get_goal_progress(goal_id)
- get_programme_readiness(programme_id)
- list_programmes_at_risk(department_id)
- get_scorecard(user_id, week_ending)

## Test requirements
Build an evaluation question set (at least 30 questions) with expected tool calls and figures; test that a HOD cannot get another department's data through any tool or phrasing.
