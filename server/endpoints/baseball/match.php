<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Baseball Match Details',
        'description' => 'Retrieve one baseball match by Nex id (e.g. tsdb:2482282).',
        'category' => 'baseball',
        'endpoint' => '/api/baseball/matches/{id}',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $m = $services['sports']->match('baseball', (string)$request->param('id'));
        if (!$m) { return \NexSports\Core\Response::error('NOT_FOUND', 'Match not found.', 404); }
        return \NexSports\Core\Response::success([$m], ['sport' => 'baseball']);
    },
];
