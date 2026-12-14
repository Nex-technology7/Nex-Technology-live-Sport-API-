<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Esports Results',
        'description' => 'Retrieve finished esports results for a date (default yesterday, UTC) or a league.',
        'category' => 'esports',
        'endpoint' => '/api/esports/results',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
        'parameters' => ['date' => 'YYYY-MM-DD (UTC)', 'league' => 'Provider league id', 'season' => 'Season label', 'team' => 'Team id or name filter', 'search' => 'Free-text search', 'status' => 'Match status filter', 'limit' => '1-200', 'page' => 'Page number'],
    ],
    'run' => function ($request, $services) {
        $r = $services['sports']->results('esports', $request->query);
        return \NexSports\Core\Response::success($r['data'], ['sport' => 'esports', 'total' => $r['total'], 'page' => $r['page'], 'per_page' => $r['per_page'], 'last_updated' => $r['cached_at'], 'stale' => $r['stale']]);
    },
];
