<?php
declare(strict_types=1);
namespace NexSports\Core;

final class Router
{
    /** @var array<int,array{method:string,pattern:string,regex:string,meta:array,run:callable}> */
    private array $routes = [];

    public function add(string $method, string $pattern, array $meta, callable $run): void
    {
        $regex = '#^' . preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
        $this->routes[] = ['method' => strtoupper($method), 'pattern' => $pattern, 'regex' => $regex, 'meta' => $meta, 'run' => $run];
    }

    public function match(Request $request): ?array
    {
        // Static segments beat path parameters: /providers/status must win
        // over /providers/{provider}.
        $routes = $this->routes;
        usort($routes, static function ($a, $b) {
            $pa = substr_count($a['pattern'], '{');
            $pb = substr_count($b['pattern'], '{');
            return $pa <=> $pb ?: strlen($b['pattern']) <=> strlen($a['pattern']);
        });
        foreach ($routes as $route) {
            if ($route['method'] !== $request->method) {
                continue;
            }
            if (preg_match($route['regex'], $request->path, $m)) {
                foreach ($m as $k => $v) {
                    if (is_string($k)) {
                        $request->params[$k] = urldecode($v);
                    }
                }
                return $route;
            }
        }
        return null;
    }

    public function routes(): array
    {
        return $this->routes;
    }
}
