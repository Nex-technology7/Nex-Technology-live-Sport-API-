<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Universal Teams',
        'description' => 'Teams for a sport (search or league).',
        'category' => 'universal',
        'endpoint' => '/api/universal/teams',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $sport = (string)($request->query['sport'] ?? 'football');
        $r = $services['sports']->teams($sport, $request->query);
        return \NexSports\Core\Response::success($r['data'], ['sport' => $sport]);
    },
];
