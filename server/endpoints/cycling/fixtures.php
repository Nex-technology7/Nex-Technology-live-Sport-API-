<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Cycling Fixtures',
        'description' => 'Retrieve cycling fixtures for a date (default today, UTC).',
        'category' => 'cycling',
        'endpoint' => '/api/cycling/fixtures',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
        'parameters' => ['date' => 'YYYY-MM-DD (UTC)', 'league' => 'Provider league id', 'season' => 'Season label', 'team' => 'Team id or name filter', 'search' => 'Free-text search', 'status' => 'Match status filter', 'limit' => '1-200', 'page' => 'Page number'],
    ],
    'run' => function ($request, $services) {
        $r = $services['sports']->fixtures('cycling', $request->query);
        return \NexSports\Core\Response::success($r['data'], ['sport' => 'cycling', 'total' => $r['total'], 'page' => $r['page'], 'per_page' => $r['per_page'], 'last_updated' => $r['cached_at'], 'stale' => $r['stale']]);
    },
];
