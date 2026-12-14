<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Universal Results',
        'description' => 'Cross-sport results. Filter with ?sport=football.',
        'category' => 'universal',
        'endpoint' => '/api/universal/results',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
        'parameters' => ['sport' => 'Sport slug', 'date' => 'YYYY-MM-DD', 'limit' => '1-200', 'page' => 'Page'],
    ],
    'run' => function ($request, $services) {
        $r = $services['sports']->universal('results', $request->query);
        return \NexSports\Core\Response::success($r['data'], ['total' => count($r['data']), 'provider_errors' => $r['errors']]);
    },
];
