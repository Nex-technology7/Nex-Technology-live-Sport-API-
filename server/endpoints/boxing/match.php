<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Boxing Match Details',
        'description' => 'Retrieve one boxing match by Nex id (e.g. tsdb:2482282).',
        'category' => 'boxing',
        'endpoint' => '/api/boxing/matches/{id}',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $m = $services['sports']->match('boxing', (string)$request->param('id'));
        if (!$m) { return \NexSports\Core\Response::error('NOT_FOUND', 'Match not found.', 404); }
        return \NexSports\Core\Response::success([$m], ['sport' => 'boxing']);
    },
];
