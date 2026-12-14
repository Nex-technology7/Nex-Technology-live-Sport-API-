# Testing results — 2026-12-14

Environment: PHP 8.3.6, PostgreSQL 16 (local test harness standing in for
Supabase; production config targets Supabase PostgreSQL), Node 24, Vite build.

## Backend test suite (`php tests/run.php`) — ALL PASSED

- Endpoint discovery registers **197 endpoints**, zero invalid/duplicate modules.
- Routes verified: status, football live/fixtures, F1 races, provider status,
  auth register, OpenAPI, universal live.
- No API-key, billing or subscription endpoints exist.
- Normalization: status mapping, scores, source/freshness fields.
- Public provider responses contain no credentials.
- OpenAPI document generated (195 paths).
- Router path-parameter matching.
- Live provider checks with real data:
  - Football fixtures 2026-12-14 → Juventus vs Monza etc. (TheSportsDB)
  - EPL standings 2026-2027 → Arsenal top (TheSportsDB)
  - F1 2026 races → 23 races (Jolpica)
  - NHL schedule 2026-12-14 → 5 games (NHL API)
  - Top scorers without API-Football → honest `503` availability error

## HTTP integration tests (PHP built-in server)

- `GET /api/status` → online, database connected, 197 endpoints, no errors.
- Register → immediate login, session cookie, CSRF token issued.
- `GET /api/auth/me`, `PATCH /api/auth/account` (CSRF enforced) → OK.
- Normal user on `/api/admin/overview` → `403`.
- Super Admin login → overview counts from the database (2 users, 17 sports,
  5 enabled providers, 197 endpoints).
- Admin sync football + hockey → 3 + 5 records persisted; re-sync produced
  **zero duplicates** (provider-mapping upserts).
- Sync worker CLI (`workers/sync-sports.php --once`) → cricket persisted.
- Endpoint toggle: disable `/api/football/live` → next request `404`;
  re-enable → `200`.
- Provider toggle: disable TheSportsDB → public status `disabled`; re-enable OK.
- Provider test endpoint → real OpenF1 check, `active`, ~930ms.
- Forgot password → admin-assisted recovery request recorded (no email sent,
  by design); wrong password → `400`.
- Invalid date parameter → `400 INVALID_PARAMETERS`; unknown route → `404`;
  unauthenticated `/api/auth/me` → `401`.
- Live endpoints returned real normalized data for football, basketball,
  cricket, hockey (NHL), baseball (MLB, 2026-07-04 finals), F1 standings
  (Antonelli leading 2026), teams (Arsenal), players (Mbappé), match detail.
- `GET /api/football/live` with nothing live → honest empty result + note.
- `GET /api/tennis/rankings` → `503 DATA_NOT_AVAILABLE` (no free provider).

## Migrations

`php workers/migrate.php` applied all three migrations cleanly (31 tables,
17 sports seeded, 6 providers seeded, RLS policies guarded for Supabase's
`anon` role). Super Admin bootstrap from env vars verified.

## Frontend

`npm run build` (TypeScript + Vite) → success. Production bundle ~288 kB
(89 kB gzip). Vercel proxy function tested against the PHP backend: GET
fixtures `200` with real data; POST login correctly forwarded (`503` when
database unconfigured, `200` when connected). Render URL never exposed.

## Bugs found and fixed during testing

1. Apostrophe in generated endpoint descriptions broke PHP parsing → fixed.
2. Generated sport endpoints contained a literal `{sport}` placeholder → fixed.
3. `/api/providers/status` was shadowed by `/api/providers/{provider}` →
   router now prefers static segments over parameters.
4. `getallheaders()` unavailable under CLI SAPI → fallback added.
5. Bootstrap crashed before migrations existed → override lookup is now guarded.
6. RLS policy referenced Supabase-only `anon` role → guarded with a role check.
7. PDO bound PHP `false` as empty string for PostgreSQL booleans → explicit
   `'true'/'false'` binding in admin toggles.
8. NHL standings rank used the wrong sequence field → fixed.
9. Direct navigation to /admin bounced to login before the session check finished → auth loading state added (found during the local visual tour).
10. Broken team-badge images now hide gracefully instead of showing broken icons.
