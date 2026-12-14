<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Baseball Fixtures',
        'description' => 'Retrieve baseball fixtures for a date (default today, UTC).',
        'category' => 'baseball',
        'endpoint' => '/api/baseball/fixtures',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
        'parameters' => ['date' => 'YYYY-MM-DD (UTC)', 'league' => 'Provider league id', 'season' => 'Season label', 'team' => 'Team id or name filter', 'search' => 'Free-text search', 'status' => 'Match status filter', 'limit' => '1-200', 'page' => 'Page number'],
    ],
    'run' => function ($request, $services) {
        $r = $services['sports']->fixtures('baseball', $request->query);
        return \NexSports\Core\Response::success($r['data'], ['sport' => 'baseball', 'total' => $r['total'], 'page' => $r['page'], 'per_page' => $r['per_page'], 'last_updated' => $r['cached_at'], 'stale' => $r['stale']]);
    },
];
