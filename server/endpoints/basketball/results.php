<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Basketball Results',
        'description' => 'Retrieve finished basketball results for a date (default yesterday, UTC) or a league.',
        'category' => 'basketball',
        'endpoint' => '/api/basketball/results',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
        'parameters' => ['date' => 'YYYY-MM-DD (UTC)', 'league' => 'Provider league id', 'season' => 'Season label', 'team' => 'Team id or name filter', 'search' => 'Free-text search', 'status' => 'Match status filter', 'limit' => '1-200', 'page' => 'Page number'],
    ],
    'run' => function ($request, $services) {
        $r = $services['sports']->results('basketball', $request->query);
        return \NexSports\Core\Response::success($r['data'], ['sport' => 'basketball', 'total' => $r['total'], 'page' => $r['page'], 'per_page' => $r['per_page'], 'last_updated' => $r['cached_at'], 'stale' => $r['stale']]);
    },
];
