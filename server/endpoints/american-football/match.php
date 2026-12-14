<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'American Football Match Details',
        'description' => 'Retrieve one american football match by Nex id (e.g. tsdb:2482282).',
        'category' => 'american-football',
        'endpoint' => '/api/american-football/matches/{id}',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $m = $services['sports']->match('american-football', (string)$request->param('id'));
        if (!$m) { return \NexSports\Core\Response::error('NOT_FOUND', 'Match not found.', 404); }
        return \NexSports\Core\Response::success([$m], ['sport' => 'american-football']);
    },
];
