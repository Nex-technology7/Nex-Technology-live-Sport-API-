<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Providers',
        'description' => 'List publicly visible providers.',
        'category' => 'providers',
        'endpoint' => '/api/providers',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        return \NexSports\Core\Response::success($services['providers']->publicList());
    },
];
