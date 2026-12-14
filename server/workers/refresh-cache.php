<?php
declare(strict_types=1);
/** Warm the cache for today's fixtures across core sports. */
$services = require dirname(__DIR__) . '/src/bootstrap.php';
foreach (['football', 'basketball', 'cricket', 'hockey', 'baseball'] as $sport) {
    try {
        $r = $services['sports']->fixtures($sport, ['date' => gmdate('Y-m-d')]);
        echo "$sport: " . count($r['data']) . " fixtures cached" . PHP_EOL;
    } catch (\Throwable $e) {
        echo "$sport: ERROR " . $e->getMessage() . PHP_EOL;
    }
}
