<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Cricket Series',
        'description' => 'Cricket series/competitions known to configured providers.',
        'category' => 'cricket',
        'endpoint' => '/api/cricket/series',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $r = $services['sports']->leagues('cricket');
        return \NexSports\Core\Response::success($r['data'], ['sport' => 'cricket']);
    },
];
