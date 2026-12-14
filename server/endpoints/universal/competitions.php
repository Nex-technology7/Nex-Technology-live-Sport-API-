<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Universal Competitions',
        'description' => 'Competitions for a sport.',
        'category' => 'universal',
        'endpoint' => '/api/universal/competitions',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $sport = (string)($request->query['sport'] ?? 'football');
        $r = $services['sports']->leagues($sport);
        return \NexSports\Core\Response::success($r['data'], ['sport' => $sport]);
    },
];
