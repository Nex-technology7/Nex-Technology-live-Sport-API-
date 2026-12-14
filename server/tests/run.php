<?php
declare(strict_types=1);
/**
 * Backend test suite: endpoint discovery, duplicate rejection,
 * normalization, and live provider smoke checks.
 * Usage: php tests/run.php [--offline]
 */
$offline = in_array('--offline', $argv, true);
$failures = 0;
function check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    echo ($ok ? 'PASS' : 'FAIL') . "  $name" . ($detail ? " — $detail" : '') . PHP_EOL;
    if (!$ok) { $failures++; }
}

$services = require dirname(__DIR__) . '/src/bootstrap.php';

// 1. Endpoint discovery
$endpoints = $services['registry']['endpoints'];
check('endpoint discovery registers 150+ endpoints', count($endpoints) >= 150, count($endpoints) . ' endpoints');
check('no invalid/duplicate endpoint modules', $services['registry']['errors'] === [], json_encode($services['registry']['errors']));

$paths = array_map(static fn($e) => $e['method'] . ' ' . $e['endpoint'], $endpoints);
foreach (['GET /api/status', 'GET /api/football/live', 'GET /api/football/fixtures', 'GET /api/motorsports/formula-1/races', 'GET /api/providers/status', 'POST /api/auth/register', 'GET /api/openapi.json', 'GET /api/universal/live'] as $p) {
    check("route exists: $p", in_array($p, $paths, true));
}

// 2. No forbidden systems
$all = json_encode($endpoints);
check('no api-key endpoints', !str_contains(strtolower((string)$all), 'api-key') && !str_contains(strtolower((string)$all), 'api_key'));
check('no billing endpoints', !str_contains(strtolower((string)$all), 'billing') && !str_contains(strtolower((string)$all), 'subscription'));

// 3. Normalization
$m = \NexSports\Services\NormalizationService::tsdbEvent([
    'idEvent' => '1', 'strLeague' => 'Test League', 'idLeague' => '9',
    'strHomeTeam' => 'A', 'strAwayTeam' => 'B', 'intHomeScore' => '2', 'intAwayScore' => '1',
    'strStatus' => 'Match Finished', 'strTimestamp' => '2026-12-14T19:45:00',
], 'football', gmdate('c'));
check('normalization maps finished status', $m['status'] === 'FINISHED' && $m['home_score'] === 2);
check('normalization keeps source + freshness', $m['source'] === 'thesportsdb' && isset($m['last_synced_at']));

// 4. Public provider responses never leak secrets
$public = json_encode($services['providers']->publicList());
check('public providers expose no keys', !str_contains((string)$public, 'API_FOOTBALL') && !str_contains(strtolower((string)$public), 'password'));

// 5. OpenAPI generation
$gen = new \NexSports\Core\OpenApiGenerator($endpoints, 'https://nex-sports-api.vercel.app');
$doc = $gen->document();
check('openapi document generated', ($doc['openapi'] ?? '') === '3.0.3' && count($doc['paths']) >= 100, count($doc['paths']) . ' paths');

// 6. Router match
$req = new \NexSports\Core\Request('GET', '/api/football/matches/tsdb:2482282');
$route = $services['router']->match($req);
check('router matches path params', $route !== null && ($req->params['id'] ?? '') === 'tsdb:2482282');

// 7. Live provider smoke checks (real data)
if (!$offline) {
    try {
        $fixtures = $services['sports']->fixtures('football', ['date' => '2026-12-14', 'limit' => 5]);
        check('live provider: football fixtures 2026-12-14', count($fixtures['data']) > 0, count($fixtures['data']) . ' fixtures, first: ' . ($fixtures['data'][0]['home_team']['name'] ?? '?'));
    } catch (\Throwable $e) {
        check('live provider: football fixtures 2026-12-14', false, $e->getMessage());
    }
    try {
        $standings = $services['sports']->standings('football', ['league' => '4328', 'season' => '2026-2027']);
        check('live provider: EPL standings', count($standings['data']) > 0, 'leader: ' . ($standings['data'][0]['team']['name'] ?? '?'));
    } catch (\Throwable $e) {
        check('live provider: EPL standings', false, $e->getMessage());
    }
    try {
        $f1 = $services['sports']->f1('races', ['season' => '2026']);
        check('live provider: F1 2026 races', count($f1['data']) >= 20, count($f1['data']) . ' races');
    } catch (\Throwable $e) {
        check('live provider: F1 2026 races', false, $e->getMessage());
    }
    try {
        $hockey = $services['sports']->fixtures('hockey', ['date' => '2026-12-14']);
        check('live provider: NHL schedule 2026-12-14', count($hockey['data']) > 0, count($hockey['data']) . ' games');
    } catch (\Throwable $e) {
        check('live provider: NHL schedule 2026-12-14', false, $e->getMessage());
    }
    try {
        $services['sports']->topScorers(['league' => '39', 'season' => '2026']);
        check('top scorers honest availability', $services['providers']->isConfigured('api-football'), 'returned data without API-Football configured');
    } catch (\Throwable $e) {
        check('top scorers honest availability', str_contains($e->getMessage(), 'not configured'), $e->getMessage());
    }
}

echo PHP_EOL . ($failures === 0 ? 'ALL TESTS PASSED' : "$failures TEST(S) FAILED") . PHP_EOL;
exit($failures === 0 ? 0 : 1);
