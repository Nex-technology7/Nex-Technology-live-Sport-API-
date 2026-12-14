<?php
declare(strict_types=1);
/**
 * Background synchronization worker.
 * Usage: php workers/sync-sports.php [--once] [--sport=football] [--date=2026-12-14]
 * Without --once it loops: live-window sports every 60s, others every 15 min,
 * respecting provider rate limits via the cache layer and backoff in HttpClient.
 */
$services = require dirname(__DIR__) . '/src/bootstrap.php';

$args = [];
foreach ($argv as $a) {
    if (str_starts_with($a, '--') && str_contains($a, '=')) {
        [$k, $v] = explode('=', substr($a, 2), 2);
        $args[$k] = $v;
    }
}
$once = in_array('--once', $argv, true);
$sports = isset($args['sport']) ? [$args['sport']] : ['football', 'basketball', 'cricket', 'hockey', 'baseball', 'tennis'];
$date = $args['date'] ?? null;

do {
    foreach ($sports as $sport) {
        try {
            $r = $services['sync']->syncSport($sport, $date);
            echo '[' . gmdate('c') . "] $sport: fetched={$r['records_fetched']} persisted={$r['records_persisted']} db=" . ($r['database_connected'] ? 'yes' : 'no') . PHP_EOL;
        } catch (\Throwable $e) {
            echo '[' . gmdate('c') . "] $sport: ERROR " . $e->getMessage() . PHP_EOL;
            if ($services['db']->pdo()) {
                $services['db']->execute('INSERT INTO provider_sync_logs (sport_slug, status, error, started_at, finished_at) VALUES (?, ?, ?, now(), now())', [$sport, 'failed', $e->getMessage()]);
            }
        }
    }
    if (!$once) {
        sleep(60);
    }
} while (!$once);
