<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'OpenAPI JSON',
        'description' => 'Automatically generated OpenAPI 3.0 document.',
        'category' => 'general',
        'endpoint' => '/api/openapi.json',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $gen = new \NexSports\Core\OpenApiGenerator($services['registry']['endpoints'], $services['app']['url']);
        return \NexSports\Core\Response::raw(json_encode($gen->document(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), 'application/json');
    },
];
