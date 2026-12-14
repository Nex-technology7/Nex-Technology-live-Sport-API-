<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Admin Endpoints',
        'description' => 'All automatically discovered endpoints.',
        'category' => 'admin',
        'endpoint' => '/api/admin/endpoints',
        'method' => 'GET',
        'auth' => true,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $services['auth']->requireAdmin();
        return \NexSports\Core\Response::success($services['registry']['endpoints'], ['errors' => $services['registry']['errors']]);
    },
];
