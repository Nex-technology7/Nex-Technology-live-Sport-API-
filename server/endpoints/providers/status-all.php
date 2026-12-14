<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'All Provider Statuses',
        'description' => 'Live connection health overview for all providers.',
        'category' => 'providers',
        'endpoint' => '/api/providers/status',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        return \NexSports\Core\Response::success($services['health']->all());
    },
];
