<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'American Football Players',
        'description' => 'Search american football players (?search=) or list a team squad (?team=).',
        'category' => 'american-football',
        'endpoint' => '/api/american-football/players',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
        'parameters' => ['date' => 'YYYY-MM-DD (UTC)', 'league' => 'Provider league id', 'season' => 'Season label', 'team' => 'Team id or name filter', 'search' => 'Free-text search', 'status' => 'Match status filter', 'limit' => '1-200', 'page' => 'Page number'],
    ],
    'run' => function ($request, $services) {
        $r = $services['sports']->players('american-football', $request->query);
        return \NexSports\Core\Response::success($r['data'], ['sport' => 'american-football', 'last_updated' => $r['cached_at'], 'stale' => $r['stale']]);
    },
];
