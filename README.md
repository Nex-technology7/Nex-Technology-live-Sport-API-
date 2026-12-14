<div align="center">

<img src="docs/assets/banner.svg" alt="NEX SPORTS API — Real sports data. One clean REST API." width="100%">

<br>

[![Live Site](https://img.shields.io/badge/Live-nex--sports--api.vercel.app-ff6a00?style=for-the-badge&logo=vercel&logoColor=white)](https://nex-sports-api.vercel.app)
[![API](https://img.shields.io/badge/API-Free%20%26%20Open-111111?style=for-the-badge)](https://nex-sports-api.vercel.app/api/status)
[![YouTube](https://img.shields.io/badge/YouTube-Nex%20Tech-ff0000?style=for-the-badge&logo=youtube&logoColor=white)](https://www.youtube.com/@nex-technology)
[![PHP](https://img.shields.io/badge/PHP-8.3-777bb4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![React](https://img.shields.io/badge/React%20%2B%20TypeScript-19-61dafb?style=for-the-badge&logo=react&logoColor=111827)](https://react.dev/)
[![Supabase](https://img.shields.io/badge/Supabase-PostgreSQL-3fcf8e?style=for-the-badge&logo=supabase&logoColor=white)](https://supabase.com/)

### Live scores, fixtures, standings, teams and players — across 17 sports, through one API.

**No API key. No subscription. No fake data. Ever.**

[🌐 Live site](https://nex-sports-api.vercel.app) ·
[📚 API documentation](https://nex-sports-api.vercel.app/docs) ·
[🧪 API playground](https://nex-sports-api.vercel.app/playground) ·
[▶️ Watch the build on YouTube](https://www.youtube.com/@nex-technology)

</div>

<img src="docs/assets/divider.svg" alt="" width="100%">

## What is NEX SPORTS API?

NEX SPORTS API is a production-ready, multi-sport data platform built by
**Nex Technology**. It pulls real sports information from verified external
providers, normalises it into one consistent format, stores it in Supabase
PostgreSQL, and serves it through a clean public REST API.

Every public endpoint is **free and open** — no API keys, no subscriptions,
no billing, no email verification. Developer accounts exist only for access
to the dashboard; the sports data itself belongs to everyone.

> **The golden rule:** if a provider does not genuinely supply a piece of
> data, the API says so. No mock scores, no simulated live matches, no
> invented statistics — honest availability instead of pretend features.

## ✨ Highlights

- 🏟️ **17 sports, one API** — football, basketball, tennis, cricket, ice
  hockey, American football, baseball, Formula 1, rugby, volleyball, golf,
  MMA, boxing, athletics, cycling, handball and esports.
- 🔌 **197 auto-discovered endpoints** — drop a PHP module into a category
  folder and its route, documentation and registry entry appear
  automatically. No manual route registration.
- 📡 **Real providers only** — TheSportsDB, OpenF1, Jolpica F1, the NHL
  Official API and the MLB Stats API, each used within its published limits,
  with optional API-Football for deep football data.
- 🗄️ **Supabase PostgreSQL persistence** — normalised matches, teams,
  players, standings and provider health, with idempotent provider-ID
  mapping and Row Level Security.
- 📖 **Self-documenting** — public endpoint registry and OpenAPI docs are
  generated from endpoint metadata, so the documentation can never drift
  from the code.
- 🖥️ **Full platform, not just an API** — public website, API playground,
  developer dashboard and a protected Super Admin console with provider
  management, health checks and sync controls.
- 🔐 **Secure by design** — Argon2id password hashing, secure PHP sessions,
  CSRF protection, and provider secrets that never leave the server.

<img src="docs/assets/divider.svg" alt="" width="100%">

## ⚡ Quick start

No sign-up, no key — just call it:

```bash
# Live football matches
curl "https://nex-sports-api.vercel.app/api/football/live"

# Today's fixtures
curl "https://nex-sports-api.vercel.app/api/football/fixtures?date=2026-12-14"

# League standings
curl "https://nex-sports-api.vercel.app/api/football/standings?league=4328&season=2026-2027"

# Search teams
curl "https://nex-sports-api.vercel.app/api/football/teams?search=Arsenal"

# Everything live, across every sport
curl "https://nex-sports-api.vercel.app/api/universal/live"

# Formula 1 championship standings
curl "https://nex-sports-api.vercel.app/api/motorsports/formula-1/standings"

# Provider health and the full endpoint registry
curl "https://nex-sports-api.vercel.app/api/providers/status"
curl "https://nex-sports-api.vercel.app/api/public/endpoints"
```

Every response follows the same envelope:

```json
{
  "success": true,
  "data": [],
  "meta": {
    "sport": "football",
    "total": 0,
    "page": 1,
    "per_page": 20,
    "last_updated": "...",
    "source": "thesportsdb"
  }
}
```

Live responses also carry match status, start time, provider update time,
last synchronisation time, data freshness and the data source — so you
always know exactly how current what you're reading is.

**Common filters:** `date`, `from`, `to`, `league`, `season`, `team`,
`player`, `country`, `competition`, `status`, `search`, `page`, `limit`.

<img src="docs/assets/divider.svg" alt="" width="100%">

## 🗺️ Endpoint map

| Category | Example endpoints | What you get |
| --- | --- | --- |
| **Universal** | `/api/universal/live` · `/fixtures` · `/results` · `/standings` | Cross-sport feeds in one normalised shape |
| **Football** | `/api/football/live` · `/matches/{id}/events` · `/standings` · `/top-scorers` | Live scores, events, lineups, statistics, tables, transfers |
| **Basketball** | `/api/basketball/live` · `/standings` · `/player-stats` | Quarter scores, rosters, team and player stats |
| **Tennis** | `/api/tennis/live` · `/rankings` · `/draws` | Matches, set scores, tournaments, rankings |
| **Cricket** | `/api/cricket/live` · `/scorecard/{id}` · `/series` | Innings, runs, wickets, batting and bowling figures |
| **Ice Hockey** | `/api/hockey/live` · `/standings` · `/matches/{id}` | Period scores, NHL schedule and standings |
| **American Football** | `/api/american-football/live` · `/standings` | Quarter scores, touchdowns, player statistics |
| **Baseball** | `/api/baseball/live` · `/standings` | Innings, runs, hits, errors, MLB data |
| **Formula 1** | `/api/motorsports/formula-1/races` · `/standings` · `/laps` · `/pitstops` | Races, qualifying, drivers, constructors, circuits, timing history |
| **Rugby · Volleyball · Golf · MMA · Boxing · Athletics · Cycling · Handball · Esports** | `/api/<sport>/live` · `/fixtures` · `/results` | Served where a real provider supplies the data |
| **Providers** | `/api/providers` · `/api/providers/status` · `/api/providers/availability` | Which providers power which sports, and their live health |
| **Platform** | `/api/status` · `/api/sports` · `/api/public/endpoints` | Service health, sport registry, full endpoint catalogue |

A sport is only marked **active** when a real configured provider supplies
its data — check `GET /api/sports` and `GET /api/providers/availability`
for the current truth, not marketing.

## 📡 Providers (verified live)

| Provider | Sports | Notes |
| --- | --- | --- |
| **TheSportsDB** | 17 sports | Free key `123`. League lists are truncated and search/live features have free-tier limits — respected, never bypassed. |
| **OpenF1** | Formula 1 | Historical data from 2023 onwards is free; real-time session timing requires a paid subscription and is not claimed as free. |
| **Jolpica F1** | Formula 1 | Races, results, qualifying, standings, laps and pit stops. |
| **NHL Official API** | Ice Hockey | NHL schedule, scores and standings. |
| **MLB Stats API** | Baseball | MLB schedule, linescores, standings and teams. |
| **API-Football** *(optional)* | Football | Activates only with `API_FOOTBALL_API_KEY` and a suitable plan: live detail, events, lineups, statistics, top scorers/assists, transfers. |

Every provider is integrated from its official documentation, with its
authentication, rate limits and redistribution terms verified first.
Unofficial internal endpoints and scraping are not used.

<img src="docs/assets/divider.svg" alt="" width="100%">

## 🖼️ Preview

<table>
  <tr>
    <td width="50%">
      <strong>Public sports home</strong><br>
      <img src="docs/screenshots/01-home-dark.png" alt="NEX SPORTS API public home page" width="100%">
    </td>
    <td width="50%">
      <strong>API playground</strong><br>
      <img src="docs/screenshots/07-playground.png" alt="NEX SPORTS API playground" width="100%">
    </td>
  </tr>
</table>

The interface includes a developer dashboard, a protected Super Admin
console, full API documentation, an interactive playground, and complete
dark and light themes.

## ▶️ Watch the build

NEX SPORTS API is built in public on the **Nex Tech** YouTube channel —
project setup, provider integrations, endpoint design, deployment and the
honest lessons along the way.

<div align="center">

[![Subscribe to Nex Tech on YouTube](https://img.shields.io/badge/Subscribe-Nex%20Tech%20on%20YouTube-ff0000?style=for-the-badge&logo=youtube&logoColor=white)](https://www.youtube.com/@nex-technology?sub_confirmation=1)

**[youtube.com/@nex-technology](https://www.youtube.com/@nex-technology)** — new episodes as we build.

</div>

<img src="docs/assets/divider.svg" alt="" width="100%">

## 🏗️ Architecture

```mermaid
flowchart LR
    U[🌍 Public users<br/>& developers] --> V[Vercel<br/>React + TypeScript frontend<br/>+ /api reverse proxy]
    V --> R[Render<br/>PHP 8.3 backend · Docker]
    R --> S[(Supabase<br/>PostgreSQL)]
    R --> P1[TheSportsDB]
    R --> P2[OpenF1 · Jolpica F1]
    R --> P3[NHL · MLB]
    R -. optional .-> P4[API-Football]
    W[Sync workers<br/>GitHub Actions / Render] --> S
    W --> P1 & P2 & P3
```

- **Frontend (Vercel):** React + TypeScript + Vite. The `/api/*` proxy
  forwards method, query, headers, body and status to the backend using
  the server-side `API_BACKEND_URL` — the Render URL is never exposed in
  frontend code, documentation or API responses.
- **Backend (Render):** PHP 8.3 REST API in Docker — router, automatic
  endpoint discovery, provider adapters, normalisation, caching, auth and
  admin services.
- **Database (Supabase):** PostgreSQL only. PHP does all backend work;
  Supabase is the database infrastructure, not the backend.
- **Sync:** background workers persist fixtures, results and history on a
  schedule; live scores are served from real-time provider reads.

```
nex-sports-api/
├── server/            PHP 8.3 backend (Render, Docker)
│   ├── public/index.php        Front controller
│   ├── src/Core/               Router, EndpointLoader, Cache, Database…
│   ├── src/Auth/               Sessions, Argon2id, CSRF, Super Admin
│   ├── src/Providers/          ProviderManager, health checks, adapters
│   ├── src/Services/           SportsService, SyncService, normalisation
│   ├── endpoints/              197 auto-discovered endpoint modules
│   ├── workers/                sync-sports, refresh-cache, migrate, bootstrap-admin
│   └── database/migrations/    Supabase PostgreSQL schema + seeds + RLS
├── frontend/          React + TypeScript + Vite (Vercel)
│   └── api/[...path].js        Server-side reverse proxy to Render
├── render.yaml
└── .env.example
```

<img src="docs/assets/divider.svg" alt="" width="100%">

## 🚀 Run it yourself

**Backend:**

```bash
cd server
composer install
cp ../.env.example .env   # fill DB_* for Supabase, or leave blank for provider-only mode
php -S localhost:8080 -t public public/index.php
```

**Frontend:**

```bash
cd frontend
npm install
npm run dev   # http://localhost:5173 — proxies /api to localhost:8080
```

Without Supabase configured, public provider endpoints, caching and docs
work immediately; account, admin and persistence endpoints return a clear
`DATABASE_NOT_CONFIGURED` 503 until `DB_*` is set.

**Full production deployment** (Supabase → Render → Vercel, step by step):
see **[DEPLOYMENT.md](DEPLOYMENT.md)**.

### Deployment status

| Piece | Status |
| --- | --- |
| Frontend on Vercel | ✅ Live at [nex-sports-api.vercel.app](https://nex-sports-api.vercel.app) |
| Backend on Render | 🔄 In progress |
| Supabase database | 🔄 In progress |
| Public API through Vercel proxy | ⏳ Activates when the backend address is set |

## 🧩 Extending the platform

**Add an endpoint** — create `server/endpoints/football/top-scorers.php`
(any category folder):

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

Deploy it — the route, OpenAPI docs, public registry and admin listing
update automatically. Duplicate routes and invalid modules are rejected
and reported in `/api/status` (`endpoint_errors`). Endpoint files are
trusted source code only; dashboard users can never upload or execute PHP.

**Add a provider** — verify its official docs, base URL, auth, free-tier
limits, rate limits and redistribution terms first; then add an adapter in
`server/src/Providers/Adapters/`, register it in
`server/config/providers.php` with only the capabilities it genuinely
supports, wire it into `ProviderManager`, add normalisation, and seed it in
a new migration.

**Add a sport** — add the slug to `server/config/app.php`, seed it in
`sports`, map its provider sport name, and create endpoint modules under
`server/endpoints/<sport>/`. Mark it active only once a real provider
supplies data.

<img src="docs/assets/divider.svg" alt="" width="100%">

## 🔐 Security & principles

- Argon2id/bcrypt password hashing, secure session cookies, session
  regeneration, CSRF tokens on authenticated writes.
- No email verification, OTP, Resend or SMTP anywhere. Password recovery
  is admin-assisted.
- No API-key generation or API-key authentication for public endpoints.
  Anonymous rate limiting exists only as abuse protection.
- Provider secrets and Supabase credentials stay server-side; public
  provider responses never include credentials or backend URLs.
- The Super Admin is bootstrapped from environment variables — never
  hardcoded — and normal users never become administrators automatically.

## 🧪 Testing

```bash
cd server && php tests/run.php   # endpoint discovery, routing, normalisation, provider smoke checks
cd frontend && npm run build     # TypeScript + production build
```

## 🤝 Contributing

Issues and pull requests are welcome — especially new provider adapters
with verified documentation, and endpoint modules for sports whose data is
genuinely available. Please keep the golden rule: real data or honest
unavailability, never invented responses.

<div align="center">

**NEX SPORTS API** — real sports data, one clean REST API.

[🌐 Live site](https://nex-sports-api.vercel.app) ·
[▶️ Nex Tech on YouTube](https://www.youtube.com/@nex-technology) ·
[📦 This repository](https://github.com/Nex-technology7/Nex-Technology-live-Sport-API-)

<img src="docs/assets/footer.svg" alt="Built in public by Nex Technology — Watch the build on YouTube: youtube.com/@nex-technology" width="100%">

</div>
