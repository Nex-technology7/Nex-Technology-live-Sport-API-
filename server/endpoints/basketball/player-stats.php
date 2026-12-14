<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Basketball Player Statistics',
        'description' => 'Player statistics for a basketball game where the provider supplies them.',
        'category' => 'basketball',
        'endpoint' => '/api/basketball/player-stats',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $id = (string)($request->query['match'] ?? '');
        if ($id === '') { throw new \InvalidArgumentException('match parameter is required'); }
        $stats = $services['sports']->matchStatistics($id);
        if (!$stats) { return \NexSports\Core\Response::error('DATA_NOT_AVAILABLE', 'The configured provider does not supply player statistics for this game.', 503); }
        return \NexSports\Core\Response::success($stats, ['sport' => 'basketball']);
    },
];
