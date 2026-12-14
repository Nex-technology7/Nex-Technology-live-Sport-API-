<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Baseball Players',
        'description' => 'Search baseball players (?search=) or list a team squad (?team=).',
        'category' => 'baseball',
        'endpoint' => '/api/baseball/players',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
        'parameters' => ['date' => 'YYYY-MM-DD (UTC)', 'league' => 'Provider league id', 'season' => 'Season label', 'team' => 'Team id or name filter', 'search' => 'Free-text search', 'status' => 'Match status filter', 'limit' => '1-200', 'page' => 'Page number'],
    ],
    'run' => function ($request, $services) {
        $r = $services['sports']->players('baseball', $request->query);
        return \NexSports\Core\Response::success($r['data'], ['sport' => 'baseball', 'last_updated' => $r['cached_at'], 'stale' => $r['stale']]);
    },
];
