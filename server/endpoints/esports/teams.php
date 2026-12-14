<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Esports Teams',
        'description' => 'Search esports teams (?search=) or list teams in a league (?league=provider id).',
        'category' => 'esports',
        'endpoint' => '/api/esports/teams',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
        'parameters' => ['date' => 'YYYY-MM-DD (UTC)', 'league' => 'Provider league id', 'season' => 'Season label', 'team' => 'Team id or name filter', 'search' => 'Free-text search', 'status' => 'Match status filter', 'limit' => '1-200', 'page' => 'Page number'],
    ],
    'run' => function ($request, $services) {
        $r = $services['sports']->teams('esports', $request->query);
        return \NexSports\Core\Response::success($r['data'], ['sport' => 'esports', 'last_updated' => $r['cached_at'], 'stale' => $r['stale']]);
    },
];
