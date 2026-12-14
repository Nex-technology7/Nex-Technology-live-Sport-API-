<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'API Status',
        'description' => 'Service status, database connection and provider health summary.',
        'category' => 'general',
        'endpoint' => '/api/status',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        return \NexSports\Core\Response::success([[
            'service' => 'Nex Sports API',
            'status' => 'online',
            'database_connected' => (bool)$services['db']->pdo(),
            'database_note' => $services['db']->pdo() ? 'Supabase PostgreSQL connected.' : 'Supabase not configured yet; live provider reads and caching still work, persistence and accounts need DB_* env vars.',
            'endpoints_registered' => count($services['registry']['endpoints']),
            'endpoint_errors' => $services['registry']['errors'],
            'time_utc' => gmdate('c'),
        ]]);
    },
];
