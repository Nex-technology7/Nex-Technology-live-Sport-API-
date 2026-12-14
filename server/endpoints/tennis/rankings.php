<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Tennis Rankings',
        'description' => 'Tennis rankings availability. Returns DATA_NOT_AVAILABLE when no configured provider supplies rankings.',
        'category' => 'tennis',
        'endpoint' => '/api/tennis/rankings',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'not-available-on-free-providers',
    ],
    'run' => function ($request, $services) {
        return \NexSports\Core\Response::error('DATA_NOT_AVAILABLE', 'No configured free provider supplies official tennis rankings. Configure a rankings provider in the admin dashboard to enable this endpoint.', 503);
    },
];
