<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Sports',
        'description' => 'All registered sports with active status, providers and capabilities.',
        'category' => 'general',
        'endpoint' => '/api/sports',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        return \NexSports\Core\Response::success($services['sports']->sports());
    },
];
