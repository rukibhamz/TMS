# 02. Data model (MySQL 8, InnoDB, utf8mb4)

All tables have id, created_at and updated_at; important tables use soft deletes.

## Core
- users: entra_oid (unique), name, email (unique), job_title, department_id, manager_id, status
- departments: name, parent_id, head_user_id
- periods: name, type (quarter, year), starts_on, ends_on, status (open, closed)
- goals: level (organization, department, individual), parent_goal_id, period_id, department_id, owner_user_id, title, description, target_value, unit, current_value, weight, status
- tasks: goal_id, assignee_id, created_by, title, description, priority, status, start_date, baseline_due_date, due_date, completed_at, estimated_hours
- task_events: task_id, actor_id, type, old_value (json), new_value (json)
- extension_requests: task_id, requested_by, old_due_date, new_due_date, reason, workflow_instance_id, status
- schedule_items: user_id, date, start_time, end_time, task_id (nullable), description, status, notes
- evidence: attachable_type, attachable_id, uploaded_by, file_name, storage_key (SharePoint item ID), mime_type, size_bytes, sha256, note, status, verified_by, verified_at
- appraisal_cycles: period_id, status, opens_on, closes_on
- appraisal_criteria: cycle_id, name, description, weight
- appraisals: cycle_id, user_id, appraiser_id, status, total_score, summary, submitted_at, acknowledged_at, finalized_at
- appraisal_scores: appraisal_id, criterion_id, score, comment
- kpi_configs: scope (organization, department, role), scope_id, period_id, weights (json), effective_from
- kpi_snapshots: entity_type (user, department, organization), entity_id, period_id, metrics (json), score, computed_at
- workflow_definitions, workflow_instances, workflow_steps, workflow_actions: the generic engine
- notifications: user_id, type, payload (json), read_at
- audit_logs: actor_id, action, entity_type, entity_id, ip, metadata (json), created_at (append-only)
- chat_conversations, chat_messages, chat_tool_calls: user_id, content, tool name, arguments, result summary, created_at

## Added for programmes, scorecards and dashboards
- programmes: department_id, template_id, type, name, location, tier, start_date, end_date, status, date_status
- programme_templates, template_phases (phase_no, name, window start and end offsets in days, day_band), template_items (phase_id, ref, title, area_id, owner_role_id, offset_days)
- tasks gain: programme_id, template_item_id, ref, phase_id, area_id, owner_role_id (assignee optional); status adds To verify and N/A
- lookup_lists (department_id, list_key, options): areas, owner roles, statuses, outcome types, ratings, waiver reasons
- readiness_targets: department_id, days_to_go_max, target
- routine_templates: department_id, frequency (daily, weekly, monthly, working_days), when_text, check_text, owner_role_id, assignee_user_id (nullable), active
- routine_checks: template_id, occurrence_on (date), status (pending, done, skipped, missed), done_by, done_at, note; unique (template_id, occurrence_on) — or include assignee when per-person; this table is the completion history
- reviews: programme_id, review_type (90, 180, 365), due_date, status, decision, held_on, question, outcome_summary, proof_link
- commitments: programme_id, outcome_type, counterparty, owner_id, next_action, deadline, status, pathway_stage, proof_data, proof_testimony, proof_artefact, proof_story, system_record_ref
- risks: programme_id, title, area_id, rating, owner_id, mitigation, deadline, trigger, escalation_route, status
- schedule_templates: role_id, day_of_week, start_time, end_time, activity, expected_output; output_targets: role_id, day_of_week, metric_key, target
- scorecard_definitions: role_id, scoring_style (weighted, target), name, version; scorecard_measures: definition_id, name, weight, target, source_type (auto, entered, assessed), metric_key
- scorecard_entries: user_id, definition_id, week_ending, values (json), score, rag, serious_failure, entered_by
- dashboards: department_id, name, layout (json); dashboard_widgets: dashboard_id, type (tile, rag_table, chart, discipline_table), metric_key, config (json)
- saved_charts: owner_id, definition (json), dashboard_id
- import_jobs: source_type, file_name, mapping (json), status, report (json)

## Key indexes
tasks (assignee_id, status, due_date), tasks (goal_id), tasks (programme_id, phase_id), kpi_snapshots (entity_type, entity_id, period_id), audit_logs (actor_id, created_at), evidence (attachable_type, attachable_id)
