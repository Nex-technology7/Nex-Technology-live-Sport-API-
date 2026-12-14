<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Public Competitions',
        'description' => 'Competitions across sports (provider-known).',
        'category' => 'general',
        'endpoint' => '/api/public/competitions',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $sport = (string)($request->query['sport'] ?? 'football');
        $r = $services['sports']->leagues($sport);
        return \NexSports\Core\Response::success($r['data'], ['sport' => $sport]);
    },
];
