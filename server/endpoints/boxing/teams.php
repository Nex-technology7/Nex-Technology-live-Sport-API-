<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Boxing Teams',
        'description' => 'Search boxing teams (?search=) or list teams in a league (?league=provider id).',
        'category' => 'boxing',
        'endpoint' => '/api/boxing/teams',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
        'parameters' => ['date' => 'YYYY-MM-DD (UTC)', 'league' => 'Provider league id', 'season' => 'Season label', 'team' => 'Team id or name filter', 'search' => 'Free-text search', 'status' => 'Match status filter', 'limit' => '1-200', 'page' => 'Page number'],
    ],
    'run' => function ($request, $services) {
        $r = $services['sports']->teams('boxing', $request->query);
        return \NexSports\Core\Response::success($r['data'], ['sport' => 'boxing', 'last_updated' => $r['cached_at'], 'stale' => $r['stale']]);
    },
];
