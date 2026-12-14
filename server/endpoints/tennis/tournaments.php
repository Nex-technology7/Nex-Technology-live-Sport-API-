<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Tennis Tournaments',
        'description' => 'Tennis competitions known to configured providers.',
        'category' => 'tennis',
        'endpoint' => '/api/tennis/tournaments',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $r = $services['sports']->leagues('tennis');
        return \NexSports\Core\Response::success($r['data'], ['sport' => 'tennis']);
    },
];
