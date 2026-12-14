<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Football Top Assists',
        'description' => 'Top assists for a league/season. Requires API-Football configuration.',
        'category' => 'football',
        'endpoint' => '/api/football/top-assists',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $data = $services['sports']->topAssists($request->query);
        if ($data === null) { return \NexSports\Core\Response::error('NOT_FOUND', 'Resource not found.', 404); }
        if (is_array($data) && $data === []) { return \NexSports\Core\Response::error('DATA_NOT_AVAILABLE', 'The configured provider does not supply this data for this resource.', 503); }
        return \NexSports\Core\Response::success(is_array($data) && array_is_list($data) ? $data : [$data], ['sport' => 'football']);
    },
];
