<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Admin Overview',
        'description' => 'Platform statistics from Supabase (real counts only).',
        'category' => 'admin',
        'endpoint' => '/api/admin/overview',
        'method' => 'GET',
        'auth' => true,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $services['auth']->requireAdmin();
        $db = $services['db'];
        if (!$db->pdo()) { return \NexSports\Core\Response::error('DATABASE_NOT_CONFIGURED', 'Supabase is not configured yet.', 503); }
        $count = static fn($sql) => (int)($db->one($sql)['c'] ?? 0);
        return \NexSports\Core\Response::success([[
            'registered_users' => $count('SELECT count(*) AS c FROM users'),
            'active_sports' => $count("SELECT count(*) AS c FROM sports WHERE active = true"),
            'competitions' => $count('SELECT count(*) AS c FROM competitions'),
            'teams' => $count('SELECT count(*) AS c FROM teams'),
            'players' => $count('SELECT count(*) AS c FROM players'),
            'stored_matches' => $count('SELECT count(*) AS c FROM matches'),
            'live_matches' => $count("SELECT count(*) AS c FROM matches WHERE status IN ('LIVE','HALFTIME','IN_PROGRESS')"),
            'enabled_providers' => $count('SELECT count(*) AS c FROM providers WHERE enabled = true'),
            'disabled_providers' => $count('SELECT count(*) AS c FROM providers WHERE enabled = false'),
            'active_endpoints' => count(array_filter($services['registry']['endpoints'], static fn($e) => $e['enabled'] ?? true)),
            'recent_syncs' => $db->query('SELECT provider_slug, sport_slug, status, records_processed, started_at, finished_at FROM provider_sync_logs ORDER BY id DESC LIMIT 10'),
            'provider_health' => $services['health']->all(),
        ]]);
    },
];
