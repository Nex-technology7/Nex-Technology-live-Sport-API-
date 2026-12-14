<?php
declare(strict_types=1);
/**
 * Bootstrap the Super Admin from environment variables.
 * Set ADMIN_EMAIL and ADMIN_PASSWORD_HASH (Argon2id/bcrypt) on Render, then run:
 *   php workers/bootstrap-admin.php
 * Generate a hash: php -r "echo password_hash('your-password', PASSWORD_ARGON2ID), PHP_EOL;"
 */
$services = require dirname(__DIR__) . '/src/bootstrap.php';
$db = $services['db'];
$email = getenv('ADMIN_EMAIL');
$hash = getenv('ADMIN_PASSWORD_HASH');
if (!$email || !$hash) {
    fwrite(STDERR, "ADMIN_EMAIL and ADMIN_PASSWORD_HASH must be set.\n");
    exit(1);
}
if (!$db->pdo()) {
    fwrite(STDERR, "Database not connected. Set DB_* env vars first.\n");
    exit(1);
}
$db->execute(
    "INSERT INTO users (name, email, password_hash, role, status) VALUES ('Super Admin', ?, ?, 'super_admin', 'active')
     ON CONFLICT (email) DO UPDATE SET password_hash = EXCLUDED.password_hash, role = 'super_admin', status = 'active', updated_at = now()",
    [strtolower($email), $hash]
);
echo "Super Admin ready: $email\n";
