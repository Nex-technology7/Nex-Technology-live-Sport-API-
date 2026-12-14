<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Admin Delete User',
        'description' => 'Delete a user account.',
        'category' => 'admin',
        'endpoint' => '/api/admin/users/{id}',
        'method' => 'DELETE',
        'auth' => true,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $admin = $services['auth']->requireAdmin();
        $id = (int)$request->param('id');
        if ($id === (int)$admin['id']) { throw new \InvalidArgumentException('You cannot delete your own Super Admin account.'); }
        $services['db']->execute('DELETE FROM users WHERE id = ?', [$id]);
        $services['db']->execute("INSERT INTO admin_logs (admin_id, action, target_type, target_id) VALUES (?, 'user_deleted', 'user', ?)", [$admin['id'], $id]);
        return \NexSports\Core\Response::success([['deleted' => true]]);
    },
];
