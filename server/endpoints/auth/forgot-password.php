<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Forgot Password',
        'description' => 'Record an admin-assisted recovery request. Nex Sports API sends no email by design.',
        'category' => 'auth',
        'endpoint' => '/api/auth/forgot-password',
        'method' => 'POST',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $r = $services['auth']->requestRecovery((string)$request->input('email', ''));
        return \NexSports\Core\Response::success([$r]);
    },
];
