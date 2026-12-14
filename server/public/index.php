<?php
declare(strict_types=1);

use NexSports\Auth\SessionManager;
use NexSports\Core\Request;
use NexSports\Core\Response;
use NexSports\Middleware\CorsMiddleware;
use NexSports\Middleware\RateLimitMiddleware;

$services = require dirname(__DIR__) . '/src/bootstrap.php';

if (!CorsMiddleware::handle()) {
    exit;
}

$request = Request::fromGlobals();

if ($request->path === '/' || $request->path === '/api') {
    Response::success([
        'name' => 'Nex Sports API',
        'by' => 'Nex Technology',
        'status' => 'online',
        'documentation' => '/api/openapi.json',
        'endpoints' => '/api/public/endpoints',
        'note' => 'Public sports endpoints are free and require no API key.',
    ]);
    exit;
}

$rateLimit = new RateLimitMiddleware(dirname(__DIR__) . '/storage/ratelimit');
if (!$rateLimit->handle()) {
    exit;
}

$route = $services['router']->match($request);
if (!$route) {
    Response::error('ENDPOINT_NOT_FOUND', 'The requested endpoint does not exist. See /api/public/endpoints for the full registry.', 404);
    exit;
}

$meta = $route['meta'];

// CSRF protection for state-changing authenticated routes
if (in_array($request->method, ['POST', 'PATCH', 'DELETE'], true) && !empty($meta['auth'])) {
    $token = $request->header('x-csrf-token') ?? $request->input('csrf_token');
    if (!SessionManager::verifyCsrf(is_string($token) ? $token : null)) {
        Response::error('CSRF_FAILED', 'Missing or invalid CSRF token. Fetch /api/auth/csrf and send it as X-CSRF-Token.', 403);
        exit;
    }
}

try {
    ($route['run'])($request, $services);
} catch (\InvalidArgumentException $e) {
    Response::error('INVALID_PARAMETERS', $e->getMessage(), 400);
}
