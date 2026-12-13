# 01. Architecture, hosting and non-functional requirements

## Stack
- Frontend: Next.js (App Router), TypeScript strict, Tailwind CSS, shadcn/ui, TanStack Query, Recharts. Hosted on Vercel.
- Backend: Laravel 11 (PHP 8.3) JSON API. Packages: Laravel Sanctum (SPA cookie auth), Socialite with the Microsoft provider (Entra ID), spatie/laravel-permission, spatie/laravel-activitylog, queues, Laravel Excel.
- Database: MySQL 8 (InnoDB, utf8mb4). Cache and queues: Redis.
- Files: a SharePoint document library through Microsoft Graph, behind a storage driver. S3-compatible storage (OCI Object Storage) stays available as a fallback.
- Chatbot: the Claude API called from Laravel; model name set in environment config.

## SharePoint integration
- Entra app registration with the Sites.Selected application permission, granted by an admin to one site only. Certificate or secret in environment variables.
- The platform accesses SharePoint with this app identity, so SharePoint's own permissions are bypassed and the platform's policies are the only gate. Users never receive direct SharePoint links.
- One library, folders by year, department and programme or task; file names carry the task or item reference.
- Uploads over 4 MB use Graph upload sessions. Handle throttling (HTTP 429 with Retry-After) with queued retries.
- Later uses: publish exported reports to a library; read department workbooks from SharePoint for import.

## Hosting recommendation: Oracle Always Free server for the backend, not cPanel
- Laravel runs on cPanel, but shared hosting limits long-running queue workers, Redis, scheduled jobs, file scanning and streaming chatbot responses.
- An Oracle VM (Always Free Ampere A1 shape) can run Nginx, PHP-FPM, MySQL, Redis and Supervisor-managed queue workers on one machine at no cost.
- Risks: you own patching, security and backups. Always Free resources can be reclaimed if idle or when terms change; check current terms. The home region cannot be changed after signup, so choose the closest available region to Nigeria. For whole-organization production, plan to move to a paid instance or managed MySQL after the pilot.
- Put Cloudflare (free plan) in front of the API for DNS, TLS and basic DDoS and bot protection.
- If cPanel is preferred anyway: cron for the scheduler and `queue:work --stop-when-empty` for queues; expect to drop Horizon and Redis and keep uploads small.

## Domains and auth wiring
Use one parent domain: app.yourorg.com (Vercel) and api.yourorg.com (Oracle). Sanctum cookie auth works across subdomains of the same registrable domain. Flow: Next.js redirects to api.yourorg.com/auth/microsoft, Laravel completes the Entra OIDC flow, sets the session cookie for .yourorg.com and redirects back to the app. Register the Entra app with the API callback URL, restrict it to your tenant, and map Entra groups or an admin screen to roles.

## Environments
Local, staging (Vercel preview plus a separate staging database) and production. Deploy the API with GitHub Actions over SSH or Deployer, zero-downtime releases, migrations run on deploy.

## Environment variables (names only)
APP_URL, FRONTEND_URL, SESSION_DOMAIN, DB_*, REDIS_*, AZURE_TENANT_ID, AZURE_CLIENT_ID, AZURE_CLIENT_SECRET, AZURE_REDIRECT_URI, FILESYSTEM_DISK, S3_*, ANTHROPIC_API_KEY, ANTHROPIC_MODEL, MAIL_*, SENTRY_DSN, SHAREPOINT_SITE_ID, SHAREPOINT_DRIVE_ID

## Repository layout
- /apps/web: Next.js frontend
- /apps/api: Laravel API
- /docs: these files, ERD, API spec (OpenAPI), decisions log
- /.cursor/rules: project rules (see 10)

## Non-functional requirements
- Security: HTTPS only, secure cookies, CSRF protection, rate limiting; role and department checks in a central policy layer; every query scoped by the caller's permissions; uploads validated and scanned; secrets in environment variables.
- Privacy: appraisal and performance data is personal data under the NDPA. Minimize fields sent to the LLM, log access, define retention periods, document the lawful basis and any cross-border transfer with the organization's legal or data protection officer.
- Performance: dashboards load in under 3 seconds for 500 users; KPI snapshots computed by scheduled jobs, not on page load.
- Reliability: nightly database backup copied off the server, restore tested before launch, uptime monitoring and error tracking.
- Usability: responsive from phone to desktop, keyboard navigable, WCAG AA contrast.
- Maintainability: automated tests on KPI calculations and permission rules, a migration for every schema change, API documented with OpenAPI.
