<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Admin Providers',
        'description' => 'Provider management list with health.',
        'category' => 'admin',
        'endpoint' => '/api/admin/providers',
        'method' => 'GET',
        'auth' => true,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $services['auth']->requireAdmin();
        return \NexSports\Core\Response::success(array_map(static fn($p) => array_merge($p, ['health' => $services['health']->check($p['id'])]), $services['providers']->publicList()));
    },
];
