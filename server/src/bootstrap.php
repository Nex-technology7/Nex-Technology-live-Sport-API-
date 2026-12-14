<?php
declare(strict_types=1);

use NexSports\Auth\AuthService;
use NexSports\Core\Cache;
use NexSports\Core\Database;
use NexSports\Core\EndpointLoader;
use NexSports\Core\Env;
use NexSports\Core\ErrorHandler;
use NexSports\Core\Router;
use NexSports\Providers\ProviderHealth;
use NexSports\Providers\ProviderManager;
use NexSports\Services\SportsService;
use NexSports\Services\SyncService;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
Env::load($root . '/.env');
Env::load(dirname($root) . '/.env');
ErrorHandler::register();

$appConfig = require $root . '/config/app.php';
$providerConfig = require $root . '/config/providers.php';

$db = new Database();
$cache = new Cache($root . '/storage/cache');
$providers = new ProviderManager($providerConfig, $db);
$health = new ProviderHealth($providers, $cache);
$sports = new SportsService($providers, $cache, $appConfig);
$auth = new AuthService($db);
$sync = new SyncService($sports, $db);

// Endpoint enable/disable overrides (admin-managed, stored in Supabase when connected)
$disabled = [];
if ($db->pdo()) {
    try {
        foreach ($db->query('SELECT endpoint FROM endpoint_registry WHERE enabled = false') as $row) {
            $disabled[] = $row['endpoint'];
        }
    } catch (\Throwable) {
        // Table may not exist before migrations run; no overrides yet.
        $disabled = [];
    }
}

$router = new Router();
$loader = new EndpointLoader($root . '/endpoints');
$registry = $loader->load($router, $disabled);

$services = [
    'db' => $db,
    'cache' => $cache,
    'providers' => $providers,
    'health' => $health,
    'sports' => $sports,
    'auth' => $auth,
    'sync' => $sync,
    'router' => $router,
    'loader' => $loader,
    'registry' => $registry,
    'app' => $appConfig,
];

return $services;
