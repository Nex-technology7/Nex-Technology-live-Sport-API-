<?php
declare(strict_types=1);
/** Run all SQL migrations in order against Supabase PostgreSQL. */
$services = require dirname(__DIR__) . '/src/bootstrap.php';
$pdo = $services['db']->pdo();
if (!$pdo) {
    fwrite(STDERR, "Database not connected. Set DB_* env vars first.\n");
    exit(1);
}
$files = glob(dirname(__DIR__) . '/database/migrations/*.sql');
sort($files);
foreach ($files as $file) {
    echo 'Applying ' . basename($file) . PHP_EOL;
    $pdo->exec((string)file_get_contents($file));
}
echo "Migrations complete.\n";
