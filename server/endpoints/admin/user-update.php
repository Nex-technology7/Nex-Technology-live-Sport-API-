<?php
declare(strict_types=1);

return [
    'meta' => [
        'name' => 'Admin Update User',
        'description' => 'Change a user role/status or reset their password (admin-assisted recovery).',
        'category' => 'admin',
        'endpoint' => '/api/admin/users/{id}',
        'method' => 'PATCH',
        'auth' => true,
        'enabled' => true,
        'availability' => 'provider-dependent',
    ],
    'run' => function ($request, $services) {
        $admin = $services['auth']->requireAdmin();
        $id = (int)$request->param('id');
        $db = $services['db'];
        if (!empty($request->body['role']) && in_array($request->body['role'], ['user', 'super_admin'], true)) {
            $db->execute('UPDATE users SET role = ?, updated_at = now() WHERE id = ?', [$request->body['role'], $id]);
        }
        if (!empty($request->body['status']) && in_array($request->body['status'], ['active', 'suspended'], true)) {
            $db->execute('UPDATE users SET status = ?, updated_at = now() WHERE id = ?', [$request->body['status'], $id]);
        }
        if (!empty($request->body['new_password'])) {
            if (strlen((string)$request->body['new_password']) < 8) { throw new \InvalidArgumentException('Password must be at least 8 characters.'); }
            $db->execute('UPDATE users SET password_hash = ?, updated_at = now() WHERE id = ?', [\NexSports\Auth\AuthService::hashPassword((string)$request->body['new_password']), $id]);
        }
        $db->execute("INSERT INTO admin_logs (admin_id, action, target_type, target_id, details) VALUES (?, 'user_updated', 'user', ?, ?)", [$admin['id'], $id, json_encode(array_keys($request->body))]);
        $user = $db->one('SELECT id, name, email, role, status FROM users WHERE id = ?', [$id]);
        return \NexSports\Core\Response::success([$user]);
    },
];
