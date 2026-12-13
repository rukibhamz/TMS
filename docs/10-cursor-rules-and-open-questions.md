# 10. Cursor rules, working method and open questions

## Rules to put in .cursor/rules
Implemented as `.cursor/rules/*.mdc` (core, api, frontend, programmes-metrics). Source rules:

- All permissions are enforced in Laravel policies and query scopes; never trust the frontend.
- No raw SQL built from user or model input. The chatbot may only call the defined tools.
- Every schema change is a migration. Every endpoint has a request validation class, a resource transformer and a feature test.
- KPI and late-task logic live in one service class with unit tests covering the rules in 05.
- Baseline due dates are immutable; the due date changes only through approved extension requests.
- Store scores and percentages as decimals, never floats.
- Use TypeScript strict mode, generate API types from the OpenAPI spec, and build UI from shadcn/ui components with the single theme file.
- Do not log secrets, tokens, appraisal comments or document contents.
- Make small commits per feature and record any decision not covered here in /docs/decisions.md.

Additional rules for programmes, scorecards and dashboards:
- Template due dates are always start date + offset. Recalculating after a date change never touches Done items or items with an approved extension.
- Readiness, RAG, phase-today and scorecard calculations live in one service with unit tests; thresholds are read from configuration.
- Dashboard widgets, charts and chatbot tools call the same metric functions; never duplicate a formula.
- Imports are idempotent and always produce a preview and a problem report before committing.
- Department-specific lists (statuses, areas, roles, ratings) come from lookup_lists, never hard-coded enums.

## How to run the build in Cursor
Work phase by phase using the build order in 00. For each phase, give Cursor @docs/00-overview.md plus the files listed for that phase and ask it to: (1) produce an implementation plan (migrations, models, endpoints, files) and wait for approval, (2) implement the API with tests, (3) implement the screens against the API, (4) run the tests and fix failures. Review the diff and the permission tests before moving on. Check the Entra SSO wiring and the permission matrix by hand; they are the highest-risk parts.

Starter prompt for Phases 0 and 1:
> Read @docs/00-overview.md, @docs/01-architecture.md, @docs/02-data-model.md and the rules in .cursor/rules. We are building Phase 0 and Phase 1 only: monorepo with /apps/web (Next.js) and /apps/api (Laravel 11), MySQL migrations for users, departments, periods and audit_logs, Entra ID sign-in through Socialite and Sanctum, role policies, and the app shell. Do not build anything from later phases. First give me an implementation plan and the list of files you will create. Wait for my approval before writing code.

## Open questions and assumptions
1. Number of staff, departments and HODs (assumed under 500 users).
2. Any existing appraisal criteria or KPI framework from HR (defaults in 05 are placeholders).
3. Policy on extensions, priority weighting and shared tasks.
4. Brand colors and logo.
5. Which roles may ask the chatbot about individual staff.
6. Retention period for evidence and appraisal records.
7. Whether personal data may be processed by an external LLM provider under the organization's policy and the NDPA.
8. File storage: SharePoint (decided), with OCI Object Storage as fallback. Confirm the site and library to use.
9. Production hosting after the pilot: stay on Oracle or move to a paid or managed service.
10. Which other departments have workbooks and dashboards like the Events one? Each becomes a template and dashboard configuration.
11. Who maintains the 98-item Events template, and are the day offsets final?
12. Which scorecard measures can be auto-measured from platform data, and which stay entered or assessed?
13. Who confirms the 172 items currently marked To verify, and by when?
14. Davos Forum 2028 and POTY 2028 have no dates yet.
15. Must the platform also integrate with Asana and HubSpot, which the Events routine refers to, or replace them?
