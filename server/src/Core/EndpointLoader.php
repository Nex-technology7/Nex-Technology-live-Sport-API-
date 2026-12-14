<?php
declare(strict_types=1);
namespace NexSports\Core;

/**
 * Automatic endpoint discovery.
 * Every PHP file under server/endpoints/** returning
 * ['meta' => [...], 'run' => callable] is registered as a route.
 * No manual route registration anywhere.
 */
final class EndpointLoader
{
    private array $errors = [];
    private array $discovered = [];

    public function __construct(private string $endpointsDir) {}

    public function load(Router $router, array $disabledRoutes = []): array
    {
        $files = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->endpointsDir));
        foreach ($it as $file) {
            if ($file->isFile() && strtolower($file->getExtension()) === 'php') {
                $files[] = $file->getPathname();
            }
        }
        sort($files);
        $seen = [];
        foreach ($files as $path) {
            try {
                $module = require $path;
            } catch (\Throwable $e) {
                $this->errors[] = ['file' => basename($path), 'error' => 'load_failed: ' . $e->getMessage()];
                continue;
            }
            $meta = $module['meta'] ?? null;
            $run = $module['run'] ?? null;
            if (!is_array($meta) || !is_callable($run)) {
                $this->errors[] = ['file' => basename($path), 'error' => 'invalid_module: expected meta array and run callable'];
                continue;
            }
            foreach (['name', 'endpoint', 'method', 'category'] as $required) {
                if (empty($meta[$required])) {
                    $this->errors[] = ['file' => basename($path), 'error' => "invalid_module: missing meta.$required"];
                    continue 2;
                }
            }
            $key = strtoupper((string)$meta['method']) . ' ' . $meta['endpoint'];
            if (isset($seen[$key])) {
                $this->errors[] = ['file' => basename($path), 'error' => "duplicate_route: $key"];
                continue;
            }
            $seen[$key] = true;
            $meta['enabled'] = ($meta['enabled'] ?? true) && !in_array($meta['endpoint'], $disabledRoutes, true);
            $meta['file'] = str_replace($this->endpointsDir . '/', '', $path);
            $this->discovered[] = $meta;
            if ($meta['enabled']) {
                $router->add((string)$meta['method'], (string)$meta['endpoint'], $meta, $run);
            }
        }
        return ['endpoints' => $this->discovered, 'errors' => $this->errors];
    }

    public function discovered(): array { return $this->discovered; }
    public function errors(): array { return $this->errors; }
}
