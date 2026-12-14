<?php
declare(strict_types=1);
namespace NexSports\Auth;

use NexSports\Core\Database;
use NexSports\Core\ProviderException;

/**
 * Account system with NO email verification, NO OTP, NO SMTP/Resend.
 * Registration logs the user in immediately. Password recovery is
 * admin-assisted (see forgot-password endpoint + admin reset).
 */
final class AuthService
{
    public function __construct(private Database $db) {}

    private function requireDb(): void
    {
        if (!$this->db->pdo()) {
            throw new ProviderException('Database is not configured yet. Set the Supabase DB_* environment variables on the backend and run the migrations.', '', 503);
        }
    }

    public static function hashPassword(string $password): string
    {
        return password_hash($password, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT);
    }

    public function register(string $name, string $email, string $password): array
    {
        $this->requireDb();
        $name = trim($name);
        $email = strtolower(trim($email));
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('A valid name and email address are required.');
        }
        if (strlen($password) < 8) {
            throw new \InvalidArgumentException('Password must be at least 8 characters.');
        }
        if ($this->db->one('SELECT id FROM users WHERE email = ?', [$email])) {
            throw new \InvalidArgumentException('An account with this email already exists. Please log in.');
        }
        $hash = self::hashPassword($password);
        $this->db->execute(
            'INSERT INTO users (name, email, password_hash, role, status) VALUES (?, ?, ?, ?, ?)',
            [$name, $email, $hash, 'user', 'active']
        );
        $user = $this->db->one('SELECT id, name, email, role, status, created_at FROM users WHERE email = ?', [$email]);
        SessionManager::login((int)$user['id']);
        return $this->publicUser($user);
    }

    public function login(string $email, string $password): array
    {
        $this->requireDb();
        $user = $this->db->one('SELECT * FROM users WHERE email = ?', [strtolower(trim($email))]);
        if (!$user || !password_verify($password, (string)$user['password_hash'])) {
            throw new \InvalidArgumentException('Invalid email or password.');
        }
        if (($user['status'] ?? 'active') !== 'active') {
            throw new \InvalidArgumentException('This account has been suspended. Contact the administrator.');
        }
        if (password_needs_rehash((string)$user['password_hash'], defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT)) {
            $this->db->execute('UPDATE users SET password_hash = ? WHERE id = ?', [self::hashPassword($password), $user['id']]);
        }
        $this->db->execute('UPDATE users SET last_login_at = now() WHERE id = ?', [$user['id']]);
        SessionManager::login((int)$user['id']);
        return $this->publicUser($user);
    }

    public function currentUser(): ?array
    {
        $id = SessionManager::userId();
        if (!$id || !$this->db->pdo()) {
            return null;
        }
        $user = $this->db->one('SELECT id, name, email, role, status, created_at, last_login_at FROM users WHERE id = ?', [$id]);
        return $user ? $this->publicUser($user) : null;
    }

    public function requireUser(): array
    {
        $user = $this->currentUser();
        if (!$user) {
            throw new ProviderException('Authentication required.', '', 401);
        }
        return $user;
    }

    public function requireAdmin(): array
    {
        $user = $this->requireUser();
        if (($user['role'] ?? '') !== 'super_admin') {
            throw new ProviderException('Super Admin access required.', '', 403);
        }
        return $user;
    }

    public function updateAccount(int $id, array $fields): array
    {
        $this->requireDb();
        if (!empty($fields['name'])) {
            $this->db->execute('UPDATE users SET name = ?, updated_at = now() WHERE id = ?', [trim((string)$fields['name']), $id]);
        }
        if (!empty($fields['new_password'])) {
            $current = $this->db->one('SELECT password_hash FROM users WHERE id = ?', [$id]);
            if (!$current || !password_verify((string)($fields['current_password'] ?? ''), (string)$current['password_hash'])) {
                throw new \InvalidArgumentException('Current password is incorrect.');
            }
            if (strlen((string)$fields['new_password']) < 8) {
                throw new \InvalidArgumentException('New password must be at least 8 characters.');
            }
            $this->db->execute('UPDATE users SET password_hash = ?, updated_at = now() WHERE id = ?', [self::hashPassword((string)$fields['new_password']), $id]);
            session_regenerate_id(true);
        }
        return $this->currentUser() ?? [];
    }

    /** No email delivery exists by design: record an admin-assisted recovery request. */
    public function requestRecovery(string $email): array
    {
        $this->requireDb();
        $user = $this->db->one('SELECT id FROM users WHERE email = ?', [strtolower(trim($email))]);
        if ($user) {
            $this->db->execute(
                "INSERT INTO admin_logs (admin_id, action, target_type, target_id, details) VALUES (NULL, 'recovery_requested', 'user', ?, ?)",
                [$user['id'], json_encode(['via' => 'forgot-password'])]
            );
        }
        return [
            'message' => 'If an account exists for that email, a recovery request has been recorded. Because Nex Sports API does not use email verification or email delivery, the Super Admin will reset your password after verifying your identity through your usual contact channel.',
        ];
    }

    public function publicUser(array $user): array
    {
        return [
            'id' => (int)$user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'status' => $user['status'],
            'created_at' => $user['created_at'] ?? null,
            'csrf_token' => SessionManager::csrfToken(),
        ];
    }
}
