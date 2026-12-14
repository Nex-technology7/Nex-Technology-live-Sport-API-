<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Admin Toggle Endpoint',
        'description' => 'Safely enable or disable a discovered endpoint (persisted in endpoint_registry).',
        'category' => 'admin',
        'endpoint' => '/api/admin/endpoints/toggle',
        'method' => 'POST',
        'auth' => true,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $admin = $services['auth']->requireAdmin();
        $endpoint = (string)$request->input('endpoint', '');
        $enabled = (bool)$request->input('enabled', true);
        $db = $services['db'];
        if (!$db->pdo()) { return \NexSports\Core\Response::error('DATABASE_NOT_CONFIGURED', 'Supabase is not configured yet.', 503); }
        $db->execute('INSERT INTO endpoint_registry (endpoint, enabled, updated_at) VALUES (?, ?, now()) ON CONFLICT (endpoint) DO UPDATE SET enabled = EXCLUDED.enabled, updated_at = now()', [$endpoint, $enabled ? 'true' : 'false']);
        $db->execute("INSERT INTO admin_logs (admin_id, action, target_type, details) VALUES (?, 'endpoint_toggled', 'endpoint', ?)", [$admin['id'], json_encode(['endpoint' => $endpoint, 'enabled' => $enabled])]);
        return \NexSports\Core\Response::success([['endpoint' => $endpoint, 'enabled' => $enabled, 'note' => 'Takes effect on the next request.']]);
    },
];
