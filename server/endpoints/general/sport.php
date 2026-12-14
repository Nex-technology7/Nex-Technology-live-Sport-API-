<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Sport Details',
        'description' => 'Details for one sport category.',
        'category' => 'general',
        'endpoint' => '/api/sports/{sport}',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        foreach ($services['sports']->sports() as $s) {
            if ($s['slug'] === $request->param('sport')) { return \NexSports\Core\Response::success([$s]); }
        }
        return \NexSports\Core\Response::error('NOT_FOUND', 'Unknown sport.', 404);
    },
];
