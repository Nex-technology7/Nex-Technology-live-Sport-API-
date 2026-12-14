<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Basketball Leagues',
        'description' => 'List basketball competitions known to the configured providers (free-tier lists may be truncated by the provider).',
        'category' => 'basketball',
        'endpoint' => '/api/basketball/leagues',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
        'parameters' => ['date' => 'YYYY-MM-DD (UTC)', 'league' => 'Provider league id', 'season' => 'Season label', 'team' => 'Team id or name filter', 'search' => 'Free-text search', 'status' => 'Match status filter', 'limit' => '1-200', 'page' => 'Page number'],
    ],
    'run' => function ($request, $services) {
        $r = $services['sports']->leagues('basketball');
        return \NexSports\Core\Response::success($r['data'], ['sport' => 'basketball', 'last_updated' => $r['cached_at'], 'stale' => $r['stale']]);
    },
];
