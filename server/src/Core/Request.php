<?php
declare(strict_types=1);
namespace NexSports\Core;

final class Request
{
    public array $params = [];
    public array $query;
    public array $body = [];
    public array $headers = [];

    public function __construct(
        public string $method,
        public string $path,
    ) {
        $this->query = $_GET ?? [];
        if (function_exists('getallheaders')) {
            foreach (getallheaders() ?: [] as $k => $v) {
                $this->headers[strtolower($k)] = $v;
            }
        } else {
            foreach ($_SERVER as $k => $v) {
                if (str_starts_with($k, 'HTTP_')) {
                    $this->headers[strtolower(str_replace('_', '-', substr($k, 5)))] = $v;
                }
            }
        }
        $raw = file_get_contents('php://input') ?: '';
        if ($raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $this->body = $decoded;
            }
        }
        if (!$this->body && !empty($_POST)) {
            $this->body = $_POST;
        }
    }

    public static function fromGlobals(): self
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $path = '/' . trim($uri, '/');
        return new self(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), $path === '/' ? '/' : $path);
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    public function param(string $key, mixed $default = null): mixed
    {
        return $this->params[$key] ?? $default;
    }

    public function header(string $key): ?string
    {
        return $this->headers[strtolower($key)] ?? null;
    }
}
