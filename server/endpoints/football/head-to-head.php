<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Football Head-to-Head',
        'description' => 'Recent meetings between two football teams, from real provider results.',
        'category' => 'football',
        'endpoint' => '/api/football/head-to-head',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
        'parameters' => ['team1' => 'First team name', 'team2' => 'Second team name'],
    ],
    'run' => function ($request, $services) {
        $r = $services['sports']->headToHead($request->query);
        return \NexSports\Core\Response::success($r['data'], ['sport' => 'football', 'last_updated' => $r['cached_at'], 'stale' => $r['stale']]);
    },
];
