<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Universal Players',
        'description' => 'Players for a sport (search or team).',
        'category' => 'universal',
        'endpoint' => '/api/universal/players',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $sport = (string)($request->query['sport'] ?? 'football');
        $r = $services['sports']->players($sport, $request->query);
        return \NexSports\Core\Response::success($r['data'], ['sport' => $sport]);
    },
];
