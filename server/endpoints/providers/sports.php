<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Provider Sports',
        'description' => 'Sports supported by a provider.',
        'category' => 'providers',
        'endpoint' => '/api/providers/{provider}/sports',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $p = $services['providers']->publicOne((string)$request->param('provider'));
        if (!$p) { return \NexSports\Core\Response::error('NOT_FOUND', 'Unknown provider.', 404); }
        return \NexSports\Core\Response::success(array_map(static fn($s) => ['sport' => $s], $p['sports']));
    },
];
