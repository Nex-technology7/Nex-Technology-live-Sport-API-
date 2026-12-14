<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Account',
        'description' => 'Read account settings.',
        'category' => 'auth',
        'endpoint' => '/api/auth/account',
        'method' => 'GET',
        'auth' => true,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        return \NexSports\Core\Response::success([$services['auth']->requireUser()]);
    },
];
