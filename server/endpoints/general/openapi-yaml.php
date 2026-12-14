<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'OpenAPI YAML',
        'description' => 'Automatically generated OpenAPI document (YAML).',
        'category' => 'general',
        'endpoint' => '/api/openapi.yaml',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $gen = new \NexSports\Core\OpenApiGenerator($services['registry']['endpoints'], $services['app']['url']);
        return \NexSports\Core\Response::raw($gen->yaml(), 'application/yaml');
    },
];
