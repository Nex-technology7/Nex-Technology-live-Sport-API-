<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Current User',
        'description' => 'The currently logged-in user, if any.',
        'category' => 'auth',
        'endpoint' => '/api/auth/me',
        'method' => 'GET',
        'auth' => true,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $user = $services['auth']->currentUser();
        if (!$user) { return \NexSports\Core\Response::error('UNAUTHENTICATED', 'Not logged in.', 401); }
        return \NexSports\Core\Response::success([$user]);
    },
];
