# NEX SPORTS API

A complete, production-ready multi-sport data platform by **Nex Technology**.
It retrieves real sports information from external providers, normalizes it,
stores it in Supabase PostgreSQL, and exposes it through a comprehensive
public REST API.

**Public API base URL:** `https://nex-sports-api.vercel.app/api`

The public API is free and open: **no API keys, no subscriptions, no billing,
no email verification.** Accounts exist only for the dashboard.

## What it does

- Live scores, fixtures, results, standings, teams, players, competitions
  across 17 sports, normalized into one consistent JSON format.
- Real provider data only — never mock scores or fake statistics. When a
  provider does not supply something, the API returns an honest
  `DATA_NOT_AVAILABLE` error or an empty result.
- Automatic PHP endpoint discovery: drop a PHP file into
  `server/endpoints/<category>/` and its route, documentation and admin
  listing appear automatically. No manual route registration.
- Background synchronization workers that persist normalized data to Supabase
  with idempotent provider-ID mapping.
- Public website, developer dashboard, API playground, auto-generated
  OpenAPI docs, and a protected Super Admin dashboard.
- Premium orange-and-black sports control-center UI with a full light theme.

## Supported sports

Football/Soccer, Basketball, Tennis, Cricket, Ice Hockey, American Football,
Baseball, Formula 1, Rugby, Volleyball, Golf, MMA, Boxing, Athletics,
Cycling, Handball, Esports. A sport is marked active only when a real
provider supplies its data (check `GET /api/sports` and
`GET /api/providers/availability`).

## Supported providers (verified live)

| Provider | Sports | Notes |
| --- | --- | --- |
| TheSportsDB | 17 sports | Free key `123`. Truncated league lists and search/live limits apply. |
| OpenF1 | Formula 1 | Historical data 2023+ free; real-time timing needs a paid subscription. |
| Jolpica F1 | Formula 1 | Races, results, qualifying, standings, laps, pit stops. |
| NHL Official API | Ice Hockey | NHL schedule, scores, standings. |
| MLB Stats API | Baseball | MLB schedule, linescores, standings, teams. |
| API-Football (optional) | Football | Activates only with `API_FOOTBALL_API_KEY` and a suitable plan. Enables live detail, events, lineups, statistics, top scorers/assists, transfers. |

## API examples

```bash
curl "https://nex-sports-api.vercel.app/api/football/live"
curl "https://nex-sports-api.vercel.app/api/football/fixtures?date=2026-12-14"
curl "https://nex-sports-api.vercel.app/api/football/standings?league=4328&season=2026-2027"
curl "https://nex-sports-api.vercel.app/api/football/teams?search=Arsenal"
curl "https://nex-sports-api.vercel.app/api/universal/live?sport=football"
curl "https://nex-sports-api.vercel.app/api/motorsports/formula-1/standings"
curl "https://nex-sports-api.vercel.app/api/providers/status"
curl "https://nex-sports-api.vercel.app/api/public/endpoints"
```

Response format:

```json
{
  "success": true,
  "data": [],
  "meta": { "sport": "football", "total": 0, "page": 1, "per_page": 20, "last_updated": "...", "source": "thesportsdb" }
}
```

Every live response includes match status, start time, provider update time,
last synchronization time, data freshness and data source.

## Architecture

```
nex-sports-api/
├── server/            PHP 8.3 backend (Render, Docker)
│   ├── public/index.php        Front controller
│   ├── src/Core/               Router, EndpointLoader, Cache, Database…
│   ├── src/Auth/               Sessions, Argon2id, CSRF, Super Admin
│   ├── src/Providers/          ProviderManager, health checks, adapters
│   ├── src/Services/           SportsService, SyncService, normalization
│   ├── endpoints/              Auto-discovered endpoint modules
│   ├── workers/                sync-sports, refresh-cache, migrate, bootstrap-admin
│   └── database/migrations/    Supabase PostgreSQL schema + seeds + RLS
├── frontend/          React + TypeScript + Vite (Vercel)
│   └── api/[...path].js        Server-side reverse proxy to Render
├── render.yaml
└── .env.example
```

The Vercel domain serves the frontend and proxies `/api/*` to the Render
backend using the server-side `API_BACKEND_URL` env var. The Render URL is
never exposed in frontend code, documentation, or API responses.

## Local development

Backend:

```bash
cd server
composer install
cp ../.env.example .env   # fill DB_* for Supabase, or leave blank to run provider-only mode
php -S localhost:8080 -t public public/index.php
```

Frontend:

```bash
cd frontend
npm install
npm run dev   # http://localhost:5173, proxies /api to localhost:8080
```

Without Supabase configured, public provider endpoints, caching and docs work
immediately; account/admin/persistence endpoints return a clear
`DATABASE_NOT_CONFIGURED` 503 until `DB_*` is set.

## Supabase setup

1. Create a Supabase project.
2. Copy the pooler host, database user and password into `DB_*` env vars
   (Render dashboard for production, `server/.env` locally).
3. Run migrations:

```bash
cd server && php workers/migrate.php
```

(or paste `server/database/migrations/*.sql` into the Supabase SQL editor in order.)

4. Bootstrap the Super Admin:

```bash
php -r "echo password_hash('your-strong-password', PASSWORD_ARGON2ID), PHP_EOL;"
# set ADMIN_EMAIL and ADMIN_PASSWORD_HASH, then:
php workers/bootstrap-admin.php
```

## Render deployment

1. Push this repo to GitHub.
2. In Render, create a Blueprint from `render.yaml` (or a Docker Web Service
   with root directory `server`).
3. Set the secret env vars marked `sync: false` (`DB_*`, `ADMIN_*`,
   optional `API_FOOTBALL_API_KEY`).
4. Run migrations and admin bootstrap from your machine against the same
   `DB_*` values, or use a one-off job.
5. The sync worker service runs `php workers/sync-sports.php` continuously.

Health check: `GET /api/status`.

## Vercel deployment

1. Import the repo, set root directory to `frontend`.
2. Set env vars: `VITE_API_BASE_URL=/api` and
   `API_BACKEND_URL=https://<your-render-service>.onrender.com`
   (server-side only — never prefix it with `VITE_`).
3. Deploy. The SPA is served at the Vercel domain and `/api/*` is proxied to
   Render with method, query, headers, body and status preserved.

## Adding a new endpoint

Create `server/endpoints/football/top-scorers.php` (any category folder):

```php
<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Football Top Scorers',
        'description' => 'Top scorers for a league and season.',
        'category' => 'football',
        'endpoint' => '/api/football/top-scorers',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
    ],
    'run' => function ($request, $services) {
        return \NexSports\Core\Response::success($services['sports']->topScorers($request->query));
    },
];
```

Deploy it — the route, OpenAPI docs, public registry and admin listing update
automatically. Duplicate routes and invalid modules are rejected and reported
in `/api/status` (`endpoint_errors`).

## Adding a new provider

1. Verify the official docs, base URL, auth, sports, free-tier limits, rate
   limits and redistribution terms.
2. Add an adapter in `server/src/Providers/Adapters/`.
3. Register it in `server/config/providers.php` (capabilities = only what it
   genuinely supports) and wire it in `ProviderManager`.
4. Add normalization in `NormalizationService` and route sports through
   `SportsService` with provider fallback.
5. Seed it in a new migration (`providers` + `provider_sports`).

## Adding a new sport

Add the slug to `server/config/app.php`, seed it in `sports`, map its
provider sport name, and create endpoint modules under
`server/endpoints/<sport>/`. Mark it active only once a real provider
supplies data.

## Security rules enforced by design

- Argon2id/bcrypt password hashing, secure session cookies, session
  regeneration, CSRF tokens on authenticated writes.
- No email verification, OTP, Resend or SMTP anywhere. Password recovery is
  admin-assisted (forgot-password records a request; the Super Admin resets).
- No API-key generation or API-key auth for public endpoints. Anonymous
  rate limiting exists only as abuse protection.
- Provider secrets and the Supabase service credentials stay server-side;
  public provider responses never include credentials or backend URLs.
- Endpoint files are trusted source code only — dashboard users cannot
  upload or execute PHP.

## Testing

```bash
cd server && php tests/run.php     # endpoint discovery, routing, normalization, provider smoke checks
cd frontend && npm run build       # TypeScript + production build
```

Creator: **Nex Technology**.
