<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Public Endpoint Registry',
        'description' => 'Automatically generated registry of every discovered endpoint.',
        'category' => 'general',
        'endpoint' => '/api/public/endpoints',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $list = array_map(static fn($e) => [
            'name' => $e['name'], 'description' => $e['description'] ?? '', 'category' => $e['category'],
            'endpoint' => $e['endpoint'], 'method' => $e['method'], 'auth_required' => (bool)($e['auth'] ?? false),
            'enabled' => (bool)($e['enabled'] ?? true), 'availability' => $e['availability'] ?? 'provider-dependent',
            'parameters' => $e['parameters'] ?? [],
        ], $services['registry']['endpoints']);
        return \NexSports\Core\Response::success($list, ['total' => count($list)]);
    },
];
