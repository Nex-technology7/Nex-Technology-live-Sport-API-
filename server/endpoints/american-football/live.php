<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'American Football Live Scores',
        'description' => 'Retrieve currently live american football matches from configured providers. Returns an honest empty result when nothing is live.',
        'category' => 'american-football',
        'endpoint' => '/api/american-football/live',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
        'parameters' => ['date' => 'YYYY-MM-DD (UTC)', 'league' => 'Provider league id', 'season' => 'Season label', 'team' => 'Team id or name filter', 'search' => 'Free-text search', 'status' => 'Match status filter', 'limit' => '1-200', 'page' => 'Page number'],
    ],
    'run' => function ($request, $services) {
        $r = $services['sports']->live('american-football');
        return \NexSports\Core\Response::success($r['data'], ['sport' => 'american-football', 'source' => $r['data'][0]['source'] ?? 'provider', 'last_updated' => $r['cached_at'], 'stale' => $r['stale'], 'note' => $r['note'] ?? null]);
    },
];
