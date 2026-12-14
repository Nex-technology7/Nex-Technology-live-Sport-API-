<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Universal Standings',
        'description' => 'Standings for a sport/league.',
        'category' => 'universal',
        'endpoint' => '/api/universal/standings',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $sport = (string)($request->query['sport'] ?? throw new \InvalidArgumentException('sport parameter is required'));
        $r = $services['sports']->standings($sport, $request->query);
        return \NexSports\Core\Response::success($r['data'], ['sport' => $sport]);
    },
];
