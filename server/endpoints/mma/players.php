<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'MMA Players',
        'description' => 'Search mma players (?search=) or list a team squad (?team=).',
        'category' => 'mma',
        'endpoint' => '/api/mma/players',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
        'parameters' => ['date' => 'YYYY-MM-DD (UTC)', 'league' => 'Provider league id', 'season' => 'Season label', 'team' => 'Team id or name filter', 'search' => 'Free-text search', 'status' => 'Match status filter', 'limit' => '1-200', 'page' => 'Page number'],
    ],
    'run' => function ($request, $services) {
        $r = $services['sports']->players('mma', $request->query);
        return \NexSports\Core\Response::success($r['data'], ['sport' => 'mma', 'last_updated' => $r['cached_at'], 'stale' => $r['stale']]);
    },
];
