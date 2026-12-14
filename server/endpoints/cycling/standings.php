<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Cycling Standings',
        'description' => 'Retrieve cycling standings. Requires ?league= (provider league id) except NHL/MLB defaults; optional ?season=.',
        'category' => 'cycling',
        'endpoint' => '/api/cycling/standings',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
        'parameters' => ['date' => 'YYYY-MM-DD (UTC)', 'league' => 'Provider league id', 'season' => 'Season label', 'team' => 'Team id or name filter', 'search' => 'Free-text search', 'status' => 'Match status filter', 'limit' => '1-200', 'page' => 'Page number'],
    ],
    'run' => function ($request, $services) {
        $r = $services['sports']->standings('cycling', $request->query);
        return \NexSports\Core\Response::success($r['data'], ['sport' => 'cycling', 'last_updated' => $r['cached_at'], 'stale' => $r['stale']]);
    },
];
