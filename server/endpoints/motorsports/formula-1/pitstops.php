<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Formula 1 Pit Stops',
        'description' => 'Pit stops via OpenF1 session_key or Jolpica season+round.',
        'category' => 'formula-1',
        'endpoint' => '/api/motorsports/formula-1/pitstops',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
        'parameters' => ['season' => 'Season year or current', 'round' => 'Round number', 'session_key' => 'OpenF1 session key', 'driver_number' => 'OpenF1 driver number'],
    ],
    'run' => function ($request, $services) {
        $r = $services['sports']->f1('pitstops', $request->query);
        return \NexSports\Core\Response::success(is_array($r['data']) && array_is_list($r['data']) ? $r['data'] : [$r['data']], ['sport' => 'formula-1', 'last_updated' => $r['cached_at'], 'stale' => $r['stale']]);
    },
];
