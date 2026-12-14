<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Cricket Scorecard',
        'description' => 'Scorecard for one cricket match where the provider supplies innings data.',
        'category' => 'cricket',
        'endpoint' => '/api/cricket/scorecard/{id}',
        'method' => 'GET',
        'auth' => false,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $m = $services['sports']->match('cricket', (string)$request->param('id'));
        if (!$m) { return \NexSports\Core\Response::error('NOT_FOUND', 'Match not found.', 404); }
        $stats = $services['sports']->matchStatistics((string)$request->param('id'));
        if (!$stats) { return \NexSports\Core\Response::error('DATA_NOT_AVAILABLE', 'The configured provider does not supply a full scorecard for this match.', 503); }
        return \NexSports\Core\Response::success([['match' => $m, 'scorecard' => $stats]], ['sport' => 'cricket']);
    },
];
