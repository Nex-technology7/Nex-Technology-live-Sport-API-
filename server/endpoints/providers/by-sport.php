<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Providers By Sport',
        'description' => 'Providers supporting a sport.',
        'category' => 'providers',
        'endpoint' => '/api/providers/sports/{sport}',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $sport = (string)$request->param('sport');
        $list = array_values(array_filter($services['providers']->publicList(), static fn($p) => in_array($sport, $p['sports'], true)));
        return \NexSports\Core\Response::success($list, ['sport' => $sport]);
    },
];
