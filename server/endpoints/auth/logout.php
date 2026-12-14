<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Logout',
        'description' => 'Log out and destroy the session.',
        'category' => 'auth',
        'endpoint' => '/api/auth/logout',
        'method' => 'POST',
        'auth' => true,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        \NexSports\Auth\SessionManager::logout();
        return \NexSports\Core\Response::success([['logged_out' => true]]);
    },
];
