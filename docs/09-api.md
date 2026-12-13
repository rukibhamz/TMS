# 09. API outline (REST, JSON, /api/v1)

- Auth: GET /auth/microsoft, GET /auth/microsoft/callback, POST /auth/logout, GET /me
- Org: /users, /departments, /periods
- Goals: /goals, GET /goals/{id}/progress, PATCH/DELETE /goals/{id}/progress-override
- Tasks: /tasks, POST /tasks/{id}/complete, GET /tasks/{id}/events, POST /tasks/{id}/extensions
- Schedule: /schedule-items, POST /schedule-items/generate-week, /schedule-templates, /output-targets
- Notifications: GET /notifications, PATCH /notifications/{id}/read, POST /notifications/read-all
- Reports: GET /reports/activity, GET /reports/activity.csv, GET/DELETE /reports/activity/saved
- Evidence: POST /evidence (multipart), GET /evidence/{id}/download-url, POST /evidence/{id}/verify, POST /evidence/{id}/return
- Appraisals: /appraisal-cycles, /appraisals, /appraisals/{id}/submit, /acknowledge, /dispute, /finalize
- KPI and reports: /kpi/users/{id}, /kpi/departments/{id}, /kpi/organization, /reports/export
- Workflow: GET /approvals, POST /approvals/{extension_request}/act
- Chat: POST /chat (streams the answer), GET /chat/conversations

## Added endpoints
- Programmes: /programmes, /programme-templates, POST /programmes/{id}/generate-tasks, GET /programmes/{id}/readiness
- Routines: /routine-templates, /routine-checks, /routine-checks/history, POST /routine-checks/{id}/complete, /skip
- Registers: /risks, /commitments, /reviews
- Scorecards: /scorecard-definitions, /scorecard-entries
- Dashboards and charts: /dashboards, GET /dashboards/{id}/data, /charts, POST /charts/query
- Import: POST /imports, POST /imports/{id}/preview, POST /imports/{id}/commit

Every endpoint: a request validation class, a resource transformer, a policy check and a feature test. Document in OpenAPI and generate frontend types from it.
