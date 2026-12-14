<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Public Providers',
        'description' => 'Public provider information (no credentials).',
        'category' => 'general',
        'endpoint' => '/api/public/providers',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        return \NexSports\Core\Response::success($services['providers']->publicList());
    },
];
