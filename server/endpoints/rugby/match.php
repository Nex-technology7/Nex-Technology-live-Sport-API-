<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Rugby Match Details',
        'description' => 'Retrieve one rugby match by Nex id (e.g. tsdb:2482282).',
        'category' => 'rugby',
        'endpoint' => '/api/rugby/matches/{id}',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $m = $services['sports']->match('rugby', (string)$request->param('id'));
        if (!$m) { return \NexSports\Core\Response::error('NOT_FOUND', 'Match not found.', 404); }
        return \NexSports\Core\Response::success([$m], ['sport' => 'rugby']);
    },
];
