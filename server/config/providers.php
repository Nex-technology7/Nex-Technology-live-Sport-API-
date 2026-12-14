<?php
declare(strict_types=1);
/**
 * Verified provider registry (checked live 2026-12-14).
 * Capabilities list only what each provider genuinely supports on the
 * access level configured here. Secrets are never stored in this file.
 */
return [
    'thesportsdb' => [
        'name' => 'TheSportsDB',
        'base_url' => 'https://www.thesportsdb.com/api/v1/json/' . (getenv('THESPORTSDB_API_KEY') ?: '123'),
        'documentation' => 'https://www.thesportsdb.com/docs/api',
        'sports' => ['football', 'basketball', 'tennis', 'cricket', 'hockey', 'american-football', 'baseball', 'rugby', 'volleyball', 'golf', 'mma', 'boxing', 'athletics', 'cycling', 'handball', 'esports', 'motorsports'],
        'capabilities' => ['sports', 'leagues', 'teams', 'players', 'events', 'fixtures', 'results', 'standings', 'search', 'artwork'],
        'live_data' => 'limited',
        'limitations' => 'Free tier (key 123): truncated league lists, limited search/live endpoints and rate limits. Used for metadata, events, teams, players and tables where supported.',
        'requires_key' => false,
        'priority' => 2,
    ],
    'openf1' => [
        'name' => 'OpenF1',
        'base_url' => getenv('OPENF1_BASE_URL') ?: 'https://api.openf1.org/v1',
        'documentation' => 'https://openf1.org/docs/',
        'sports' => ['formula-1'],
        'capabilities' => ['meetings', 'sessions', 'drivers', 'laps', 'positions', 'intervals', 'pitstops', 'race-control', 'weather', 'telemetry'],
        'live_data' => 'paid-access-required',
        'limitations' => 'Free tier: historical data from 2023 onward without authentication, subject to published request limits. Real-time session data requires a paid subscription.',
        'requires_key' => false,
        'priority' => 1,
    ],
    'jolpica' => [
        'name' => 'Jolpica F1',
        'base_url' => getenv('JOLPICA_BASE_URL') ?: 'https://api.jolpi.ca/ergast/f1',
        'documentation' => 'https://api.jolpi.ca/docs/',
        'sports' => ['formula-1'],
        'capabilities' => ['seasons', 'races', 'results', 'qualifying', 'drivers', 'constructors', 'circuits', 'standings', 'laps', 'pitstops'],
        'live_data' => 'none',
        'limitations' => 'Historical/results source (Ergast successor). Not a live-timing source.',
        'requires_key' => false,
        'priority' => 1,
    ],
    'nhl' => [
        'name' => 'NHL Official API',
        'base_url' => 'https://api-web.nhle.com/v1',
        'documentation' => 'https://api-web.nhle.com/v1/schedule/now',
        'sports' => ['hockey'],
        'capabilities' => ['schedule', 'scores', 'standings', 'teams', 'players'],
        'live_data' => 'supported',
        'limitations' => 'Official NHL web API; NHL competitions only. Other hockey leagues come from TheSportsDB.',
        'requires_key' => false,
        'priority' => 1,
    ],
    'mlb' => [
        'name' => 'MLB Stats API',
        'base_url' => 'https://statsapi.mlb.com/api/v1',
        'documentation' => 'https://statsapi.mlb.com/docs/',
        'sports' => ['baseball'],
        'capabilities' => ['schedule', 'scores', 'standings', 'teams', 'players', 'linescores'],
        'live_data' => 'supported',
        'limitations' => 'Official MLB Stats API; MLB/MiLB competitions only.',
        'requires_key' => false,
        'priority' => 1,
    ],
    'api-football' => [
        'name' => 'API-Football',
        'base_url' => 'https://v3.football.api-sports.io',
        'documentation' => 'https://www.api-football.com/documentation-v3',
        'sports' => ['football'],
        'capabilities' => ['fixtures', 'live', 'leagues', 'teams', 'players', 'standings', 'events', 'lineups', 'statistics', 'transfers', 'top-scorers'],
        'live_data' => 'plan-dependent',
        'limitations' => 'Optional. Active only when its API key is configured on the backend and the account plan allows the requested data.',
        'requires_key' => true,
        'priority' => 1,
    ],
];
