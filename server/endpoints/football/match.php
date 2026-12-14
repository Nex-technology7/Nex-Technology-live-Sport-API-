<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Football Match Details',
        'description' => 'Retrieve one football match by Nex id (e.g. tsdb:2482282).',
        'category' => 'football',
        'endpoint' => '/api/football/matches/{id}',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $m = $services['sports']->match('football', (string)$request->param('id'));
        if (!$m) { return \NexSports\Core\Response::error('NOT_FOUND', 'Match not found.', 404); }
        return \NexSports\Core\Response::success([$m], ['sport' => 'football']);
    },
];
