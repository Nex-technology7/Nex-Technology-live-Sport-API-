<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Ice Hockey Standings',
        'description' => 'Retrieve ice hockey standings. Requires ?league= (provider league id) except NHL/MLB defaults; optional ?season=.',
        'category' => 'hockey',
        'endpoint' => '/api/hockey/standings',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
        'parameters' => ['date' => 'YYYY-MM-DD (UTC)', 'league' => 'Provider league id', 'season' => 'Season label', 'team' => 'Team id or name filter', 'search' => 'Free-text search', 'status' => 'Match status filter', 'limit' => '1-200', 'page' => 'Page number'],
    ],
    'run' => function ($request, $services) {
        $r = $services['sports']->standings('hockey', $request->query);
        return \NexSports\Core\Response::success($r['data'], ['sport' => 'hockey', 'last_updated' => $r['cached_at'], 'stale' => $r['stale']]);
    },
];
