<?php
declare(strict_types=1);
namespace NexSports\Middleware;

use NexSports\Core\Response;

/** Anonymous abuse protection only. This is NOT an API-key or quota system. */
final class RateLimitMiddleware
{
    public function __construct(private string $dir, private int $perMinute = 240) {}

    public function handle(): bool
    {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'cli';
        $ip = trim(explode(',', (string)$ip)[0]);
        $key = hash('sha256', $ip . ':' . gmdate('YmdHi'));
        if (!is_dir($this->dir)) { @mkdir($this->dir, 0775, true); }
        $file = $this->dir . '/' . $key . '.txt';
        $count = is_file($file) ? (int)file_get_contents($file) : 0;
        $count++;
        @file_put_contents($file, (string)$count, LOCK_EX);
        header('X-RateLimit-Limit: ' . $this->perMinute);
        header('X-RateLimit-Remaining: ' . max(0, $this->perMinute - $count));
        if ($count > $this->perMinute) {
            Response::error('RATE_LIMITED', 'Too many requests. Please slow down and retry shortly.', 429);
            return false;
        }
        return true;
    }
}
