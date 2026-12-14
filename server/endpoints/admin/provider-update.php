<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Admin Update Provider',
        'description' => 'Enable/disable a provider or set its priority. Credentials are configured via backend environment variables, never through the browser.',
        'category' => 'admin',
        'endpoint' => '/api/admin/providers/{provider}',
        'method' => 'PATCH',
        'auth' => true,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $admin = $services['auth']->requireAdmin();
        $slug = (string)$request->param('provider');
        if (!$services['providers']->publicOne($slug)) { return \NexSports\Core\Response::error('NOT_FOUND', 'Unknown provider.', 404); }
        $db = $services['db'];
        if (!$db->pdo()) { return \NexSports\Core\Response::error('DATABASE_NOT_CONFIGURED', 'Supabase is not configured yet.', 503); }
        $enabled = isset($request->body['enabled']) ? ((bool)$request->body['enabled'] ? 'true' : 'false') : null;
        $priority = isset($request->body['priority']) ? (int)$request->body['priority'] : null;
        $db->execute('INSERT INTO providers (slug, name, enabled, priority) VALUES (?, ?, COALESCE(?, true), COALESCE(?, 1)) ON CONFLICT (slug) DO UPDATE SET enabled = COALESCE(?, providers.enabled), priority = COALESCE(?, providers.priority), updated_at = now()',
            [$slug, $slug, $enabled, $priority, $enabled, $priority]);
        $db->execute("INSERT INTO admin_logs (admin_id, action, target_type, details) VALUES (?, 'provider_updated', 'provider', ?)", [$admin['id'], json_encode(['provider' => $slug])]);
        return \NexSports\Core\Response::success([$services['providers']->publicOne($slug)]);
    },
];
