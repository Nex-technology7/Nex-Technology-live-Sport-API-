<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Tennis Leagues',
        'description' => 'List tennis competitions known to the configured providers (free-tier lists may be truncated by the provider).',
        'category' => 'tennis',
        'endpoint' => '/api/tennis/leagues',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
        'parameters' => ['date' => 'YYYY-MM-DD (UTC)', 'league' => 'Provider league id', 'season' => 'Season label', 'team' => 'Team id or name filter', 'search' => 'Free-text search', 'status' => 'Match status filter', 'limit' => '1-200', 'page' => 'Page number'],
    ],
    'run' => function ($request, $services) {
        $r = $services['sports']->leagues('tennis');
        return \NexSports\Core\Response::success($r['data'], ['sport' => 'tennis', 'last_updated' => $r['cached_at'], 'stale' => $r['stale']]);
    },
];
