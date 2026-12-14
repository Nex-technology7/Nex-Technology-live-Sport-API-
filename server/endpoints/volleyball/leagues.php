<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Volleyball Leagues',
        'description' => 'List volleyball competitions known to the configured providers (free-tier lists may be truncated by the provider).',
        'category' => 'volleyball',
        'endpoint' => '/api/volleyball/leagues',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
        'parameters' => ['date' => 'YYYY-MM-DD (UTC)', 'league' => 'Provider league id', 'season' => 'Season label', 'team' => 'Team id or name filter', 'search' => 'Free-text search', 'status' => 'Match status filter', 'limit' => '1-200', 'page' => 'Page number'],
    ],
    'run' => function ($request, $services) {
        $r = $services['sports']->leagues('volleyball');
        return \NexSports\Core\Response::success($r['data'], ['sport' => 'volleyball', 'last_updated' => $r['cached_at'], 'stale' => $r['stale']]);
    },
];
