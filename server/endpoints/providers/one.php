<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Provider Details',
        'description' => 'Details for one provider.',
        'category' => 'providers',
        'endpoint' => '/api/providers/{provider}',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $p = $services['providers']->publicOne((string)$request->param('provider'));
        if (!$p) { return \NexSports\Core\Response::error('NOT_FOUND', 'Unknown provider.', 404); }
        return \NexSports\Core\Response::success([$p]);
    },
];
