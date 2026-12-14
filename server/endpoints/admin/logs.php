<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Admin Audit Logs',
        'description' => 'Recent audit and synchronization logs.',
        'category' => 'admin',
        'endpoint' => '/api/admin/logs',
        'method' => 'GET',
        'auth' => true,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $services['auth']->requireAdmin();
        $db = $services['db'];
        if (!$db->pdo()) { return \NexSports\Core\Response::error('DATABASE_NOT_CONFIGURED', 'Supabase is not configured yet.', 503); }
        return \NexSports\Core\Response::success([[
            'audit' => $db->query('SELECT * FROM admin_logs ORDER BY id DESC LIMIT 50'),
            'sync' => $db->query('SELECT * FROM provider_sync_logs ORDER BY id DESC LIMIT 50'),
        ]]);
    },
];
