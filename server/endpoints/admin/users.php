<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Admin Users',
        'description' => 'List and search users.',
        'category' => 'admin',
        'endpoint' => '/api/admin/users',
        'method' => 'GET',
        'auth' => true,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $services['auth']->requireAdmin();
        $q = '%' . (string)($request->query['search'] ?? '') . '%';
        $rows = $services['db']->query('SELECT id, name, email, role, status, created_at, last_login_at FROM users WHERE name ILIKE ? OR email ILIKE ? ORDER BY id DESC LIMIT 200', [$q, $q]);
        return \NexSports\Core\Response::success($rows);
    },
];
