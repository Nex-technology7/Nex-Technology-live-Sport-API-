<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Golf Players',
        'description' => 'Search golf players (?search=) or list a team squad (?team=).',
        'category' => 'golf',
        'endpoint' => '/api/golf/players',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
        'parameters' => ['date' => 'YYYY-MM-DD (UTC)', 'league' => 'Provider league id', 'season' => 'Season label', 'team' => 'Team id or name filter', 'search' => 'Free-text search', 'status' => 'Match status filter', 'limit' => '1-200', 'page' => 'Page number'],
    ],
    'run' => function ($request, $services) {
        $r = $services['sports']->players('golf', $request->query);
        return \NexSports\Core\Response::success($r['data'], ['sport' => 'golf', 'last_updated' => $r['cached_at'], 'stale' => $r['stale']]);
    },
];
