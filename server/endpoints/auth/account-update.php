<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Update Account',
        'description' => 'Update name or password.',
        'category' => 'auth',
        'endpoint' => '/api/auth/account',
        'method' => 'PATCH',
        'auth' => true,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $user = $services['auth']->requireUser();
        $updated = $services['auth']->updateAccount((int)$user['id'], $request->body);
        return \NexSports\Core\Response::success([$updated]);
    },
];
