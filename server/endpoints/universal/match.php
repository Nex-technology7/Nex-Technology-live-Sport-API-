<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Universal Match',
        'description' => 'One match by Nex id. Include ?sport= for correct normalization.',
        'category' => 'universal',
        'endpoint' => '/api/universal/matches/{id}',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $sport = (string)($request->query['sport'] ?? 'football');
        $m = $services['sports']->match($sport, (string)$request->param('id'));
        if (!$m) { return \NexSports\Core\Response::error('NOT_FOUND', 'Match not found.', 404); }
        return \NexSports\Core\Response::success([$m]);
    },
];
