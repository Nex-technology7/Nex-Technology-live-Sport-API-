<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Admin Sync',
        'description' => 'Trigger a synchronization run for a sport.',
        'category' => 'admin',
        'endpoint' => '/api/admin/sync',
        'method' => 'POST',
        'auth' => true,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $services['auth']->requireAdmin();
        $sport = (string)$request->input('sport', 'football');
        $date = $request->input('date') ? (string)$request->input('date') : null;
        return \NexSports\Core\Response::success([$services['sync']->syncSport($sport, $date)]);
    },
];
