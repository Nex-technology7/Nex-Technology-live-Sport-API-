<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Tennis Draws',
        'description' => 'Tournament draws availability.',
        'category' => 'tennis',
        'endpoint' => '/api/tennis/draws',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'not-available-on-free-providers',
    ],
    'run' => function ($request, $services) {
        return \NexSports\Core\Response::error('DATA_NOT_AVAILABLE', 'No configured free provider supplies tournament draws. Configure a tennis provider in the admin dashboard to enable this endpoint.', 503);
    },
];
