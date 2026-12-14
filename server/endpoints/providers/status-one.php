<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Provider Status',
        'description' => 'Live connection health for one provider (real test, cached 5 minutes).',
        'category' => 'providers',
        'endpoint' => '/api/providers/{provider}/status',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $id = (string)$request->param('provider');
        if (!$services['providers']->publicOne($id)) { return \NexSports\Core\Response::error('NOT_FOUND', 'Unknown provider.', 404); }
        return \NexSports\Core\Response::success([$services['health']->check($id)]);
    },
];
