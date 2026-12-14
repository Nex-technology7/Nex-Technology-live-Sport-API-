<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Admin Test Provider',
        'description' => 'Run a real provider connection test.',
        'category' => 'admin',
        'endpoint' => '/api/admin/providers/{provider}/test',
        'method' => 'POST',
        'auth' => true,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $services['auth']->requireAdmin();
        return \NexSports\Core\Response::success([$services['health']->check((string)$request->param('provider'))]);
    },
];
