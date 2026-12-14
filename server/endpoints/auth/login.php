<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Login',
        'description' => 'Log in with email and password.',
        'category' => 'auth',
        'endpoint' => '/api/auth/login',
        'method' => 'POST',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $user = $services['auth']->login((string)$request->input('email', ''), (string)$request->input('password', ''));
        return \NexSports\Core\Response::success([$user]);
    },
];
