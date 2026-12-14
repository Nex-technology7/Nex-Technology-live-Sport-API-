<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Basketball Match Details',
        'description' => 'Retrieve one basketball match by Nex id (e.g. tsdb:2482282).',
        'category' => 'basketball',
        'endpoint' => '/api/basketball/matches/{id}',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $m = $services['sports']->match('basketball', (string)$request->param('id'));
        if (!$m) { return \NexSports\Core\Response::error('NOT_FOUND', 'Match not found.', 404); }
        return \NexSports\Core\Response::success([$m], ['sport' => 'basketball']);
    },
];
