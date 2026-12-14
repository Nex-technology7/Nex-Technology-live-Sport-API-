<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Provider Availability',
        'description' => 'Available data types by sport and provider.',
        'category' => 'providers',
        'endpoint' => '/api/providers/availability',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $out = [];
        foreach ($services['sports']->sports() as $s) {
            $out[] = ['sport' => $s['slug'], 'active' => $s['active'], 'providers' => $s['providers'], 'capabilities' => $s['capabilities']];
        }
        return \NexSports\Core\Response::success($out);
    },
];
