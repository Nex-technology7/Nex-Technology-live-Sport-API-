<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Formula 1 Races',
        'description' => 'Race calendar for a season (Jolpica).',
        'category' => 'formula-1',
        'endpoint' => '/api/motorsports/formula-1/races',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
        'parameters' => ['season' => 'Season year or current', 'round' => 'Round number', 'session_key' => 'OpenF1 session key', 'driver_number' => 'OpenF1 driver number'],
    ],
    'run' => function ($request, $services) {
        $r = $services['sports']->f1('races', $request->query);
        return \NexSports\Core\Response::success(is_array($r['data']) && array_is_list($r['data']) ? $r['data'] : [$r['data']], ['sport' => 'formula-1', 'last_updated' => $r['cached_at'], 'stale' => $r['stale']]);
    },
];
