<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'CSRF Token',
        'description' => 'Fetch a CSRF token for authenticated state-changing requests.',
        'category' => 'auth',
        'endpoint' => '/api/auth/csrf',
        'method' => 'GET',
        'auth' => true,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        return \NexSports\Core\Response::success([['csrf_token' => \NexSports\Auth\SessionManager::csrfToken()]]);
    },
];
