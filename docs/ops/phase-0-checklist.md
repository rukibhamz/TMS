# Phase 0 ops checklist

## Entra ID app registration (required for Phase 1 SSO)

In [Azure Portal](https://portal.azure.com) → Microsoft Entra ID → App registrations → New registration:

1. **Name:** e.g. `TMS Performance Platform` (local/dev) or separate apps for staging/production.
2. **Supported account types:** Accounts in this organizational directory only (single tenant).
3. **Redirect URI (Web):**
   - Local: `http://localhost:8000/auth/microsoft/callback`
   - Staging/prod: `https://api.yourorg.com/auth/microsoft/callback`
4. After create → **Authentication**:
   - Platform: Web
   - Add the redirect URI(s) above
   - Enable ID tokens (implicit grant) only if Socialite docs for your version require it; prefer auth code flow
   - Front-channel logout URL: optional
5. **Certificates & secrets** → New client secret → copy value once into `AZURE_CLIENT_SECRET`.
6. **Overview** → copy:
   - Application (client) ID → `AZURE_CLIENT_ID`
   - Directory (tenant) ID → `AZURE_TENANT_ID`
7. **API permissions** (delegated, for sign-in):
   - Microsoft Graph: `openid`, `profile`, `email`, `User.Read`
   - Grant admin consent if your tenant requires it
8. Restrict to your tenant only (single-tenant registration already does this).

Map roles later: either Entra groups → platform roles, or Admin UI after first login (Phase 1 uses Admin assignment).

### Env vars (API)

```
AZURE_TENANT_ID=
AZURE_CLIENT_ID=
AZURE_CLIENT_SECRET=
AZURE_REDIRECT_URI=http://localhost:8000/auth/microsoft/callback
FRONTEND_URL=http://localhost:3000
SESSION_DOMAIN=localhost
SANCTUM_STATEFUL_DOMAINS=localhost:3000,127.0.0.1:3000
BOOTSTRAP_ADMIN_EMAILS=you@yourorg.com
```

Put your work email in `BOOTSTRAP_ADMIN_EMAILS` before the first sign-in so that account is created as `admin`.

## Still manual (not coded in Phase 0)

- [ ] MySQL 8 database created for local (`tms` / `tms_staging`)
- [ ] Redis (optional locally)
- [ ] Cloudflare + Oracle VM (staging/production)
- [ ] SharePoint site + Sites.Selected (Phase 4 evidence)
- [ ] Domains: `app.` / `api.` under one parent for cookie auth
