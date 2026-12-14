<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Register',
        'description' => 'Create an account and log in immediately. No email verification.',
        'category' => 'auth',
        'endpoint' => '/api/auth/register',
        'method' => 'POST',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        if ((string)$request->input('password') !== (string)$request->input('password_confirmation', $request->input('password'))) {
            throw new \InvalidArgumentException('Passwords do not match.');
        }
        $user = $services['auth']->register((string)$request->input('name', ''), (string)$request->input('email', ''), (string)$request->input('password', ''));
        return \NexSports\Core\Response::success([$user], [], 201);
    },
];
