# Decisions log

Record product or technical decisions not covered (or that change) the PRD module docs.

| Date | Decision | Rationale | Alternatives considered |
|---|---|---|---|
| 2026-12-09 | Spec files live under `/docs`; Cursor rules under `.cursor/rules` | Matches architecture repo layout in `01-architecture.md` | Keeping docs at repo root |
| 2026-12-09 | Use Laravel 13 (current `laravel/laravel` skeleton) instead of Laravel 11 from the PRD | `laravel/laravel` ^11.0.0 is blocked by Composer security advisories; latest skeleton is v13 | Pinning an insecure Laravel 11.0.0 skeleton; forcing `^11.6` with audit ignore |
| 2026-12-09 | First Entra login gets `staff`, unless email is listed in `BOOTSTRAP_ADMIN_EMAILS` | Need a safe way to create the first admin without a mock login | Always promote first user; manual `tinker` only |
| 2026-12-11 | Do not adopt OpenProject as the app; adapt its series/template/occurrence pattern for TMS routines | OpenProject is Rails PM software; recurring *tasks* are still missing there (roadmap ~2027); meetings already use series+occurrences | Fork OpenProject; clone a new task row every day; wipe daily ticks on Monday |
| 2026-12-11 | Routines: one `routine_checks` row per person per occurrence; `daily` = Mon–Fri working days | Accountability and history need a named completer; org weekdays match scorecards | Shared role tick; every calendar day |
| 2026-12-11 | Ship thin Routines Today + History before full Phase 3 programmes | User requested early slice after OpenProject review | Wait for Phase 3 only |
| 2026-12-11 | Phase 2: schedule templates use Spatie role name; extensions single HOD step; approaching-due = 3 working days | Keeps v1 simple; matches routines pattern | lookup_lists roles; multi-step workflow |
| 2026-12-11 | Staff activity reports (daily/weekly/monthly) from tasks + schedule + routines; on-demand + saved snapshots + nightly auto-generate | Staff need auto summaries before full Phase 5 dashboards; data already exists | Wait for Phase 5 exports only; manual narrative only |
| 2026-12-11 | Areas / owner roles stored as lookup list string keys, not separate tables | Matches schedule-template role strings; keeps Phase 3 lean | FK tables for areas and owner_roles |
| 2026-12-11 | Programme date change resets `baseline_due_date` and `due_date` for open items without approved extensions | Structural plan change, not a staff due-date edit; keeps on-time scoring coherent | Update due_date only; forbid baseline changes forever |
| 2026-12-11 | Import uses PhpSpreadsheet for `.xlsx`; CSV always supported; upsert by programme + ref | Architecture called for Excel; Events checklist is the preferred source | Maatwebsite/Excel wrapper only; Planner-only CSV |
| 2026-12-11 | Local passwordless login (`/auth/local`) only when `APP_ENV=local` and `ALLOW_LOCAL_LOGIN=true` | Azure Entra not required for day-to-day UI testing | Mock Socialite; always-on demo login |
| 2026-12-11 | UI direction from UI UX Pro Max: flat dense teal dashboard + orange CTA; Plus Jakarta Sans; design system in `design-system/tms/` | Professional B2B look without purple/cream AI defaults; dense enough for ops screens | Keep Source Sans + blue-grey shell |
| 2026-12-11 | Evidence storage: SharePoint/Graph when configured; local disk fallback for local/tests | Entra/SharePoint not required to develop or CI | SharePoint-only; S3-only |
| 2026-12-11 | Period KPI default blend 60% scorecard / 40% appraisal; snapshots immutable unless `--force` | Matches PRD placeholder pending HR confirmation | Equal weights; always overwrite |
| 2026-12-11 | Phase 5: one MetricsService for all dashboard/chart numbers; Recharts for standard charts; CSV export before PDF/PNG | Avoid formula drift; ship analysis UX without print pipeline | Duplicate SQL per widget; Chart.js |
| 2026-12-11 | Chatbot: fixed tools only; Claude when `ANTHROPIC_API_KEY` set, else local heuristic router for local/CI | Permission checks must run without a paid API; PRD forbids SQL-from-LLM | Always require Anthropic; mock HTTP only in tests |
| 2026-12-11 | Floating Ask chatbot on all app pages for chat-eligible roles; full `/ask` page remains | Leaders need quick access without leaving current work | Ask page only |
| 2026-12-11 | Admin Integrations UI stores Microsoft SSO + LLM settings in encrypted `system_settings` (overrides env) | IT admins must configure Entra/LLM without redeploying secrets | Env-only; secrets manager later |
| 2026-12-11 | Chat LLM is provider-agnostic (Anthropic / OpenAI / Azure / OpenAI-compatible) via admin settings | Org may switch vendors; local router remains fallback | Anthropic-only |
| 2026-12-11 | Chatbot RAG over admin-curated knowledge docs only (not evidence/appraisal text); embeddings when available, keyword fallback otherwise | User asked for RAG; PRD still forbids Q&A over uploaded evidence | Vector DB; ingest evidence |
| 2026-12-11 | RAG also retrieves permission-scoped activity reports + appraisal summaries/scores (not dispute text or evidence); individual hits audited | User asked RAG to cover reports and appraisals | Knowledge docs only; full appraisal comment dumps |
| 2026-12-11 | Tasks UI ships Board (kanban) + Table; drag to Done uses `/complete` | Design promised board view; prior kanban was missing | Table only; PATCH status=done without lateness |
| 2026-12-11 | Staff may only view/update assigned tasks (no unassigned programme peek) | Departmental queues are HOD-owned until assignment | Staff claim from unassigned pool |
| 2026-12-11 | Assigning a task auto-creates a schedule item on the assignee day (beside template blocks); complete marks linked items done | Staff day plan must include assigned work | Manual link only; separate task calendar |
| 2026-12-11 | Department `task_buckets` for grouping tasks (HOD/admin CRUD) | User asked for buckets independent of programme area_key | Reuse lookup `areas` only |
| 2026-12-11 | Phase 7 code slice: Assignments queue UI, chat eval fixture (35), expanded permission tests, OpenAPI 0.7 | Hardening continues in staging ops (UAT/backup) | Skip eval set; finance next |
| 2026-12-11 | Phase 8 finance requests on shared workflow: HOD always; Finance step when amount ≥ 1000.00 (decimal) | PRD 4.11; amount thresholds without new engine | Single-step HOD only; separate approval tables |
| 2026-12-11 | Add Spatie role `finance` for spend approval queue | Distinct from HR/executive read access | Reuse admin for all finance acts |
| 2026-12-11 | Phase 8 shipped: finance_requests API/UI, multi-step WorkflowService, OpenAPI 0.8 | Amount as decimal; threshold 1000.00 on finance step | Separate finance tables; float amounts |
| 2026-12-11 | Finance request attachments reuse Evidence morph (`finance_request`); finance role may view/download | One evidence pipeline; PRD 4.11 attachments | Separate finance_files table |
| 2026-12-13 | Finance workflow emits in-app notifications (submit→HOD, needs finance→finance role, resolve→requester) | Match extension-approval notify pattern | Email-only; silent approvals |
