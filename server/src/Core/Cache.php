<?php
declare(strict_types=1);
namespace NexSports\Core;

/** File cache fallback (database cache table is used when Supabase is connected via SyncService). */
final class Cache
{
    public function __construct(private string $dir)
    {
        if (!is_dir($this->dir)) {
            @mkdir($this->dir, 0775, true);
        }
    }

    private function file(string $key): string
    {
        return $this->dir . '/' . hash('sha256', $key) . '.json';
    }

    public function get(string $key, bool $allowStale = false): ?array
    {
        $f = $this->file($key);
        if (!is_file($f)) {
            return null;
        }
        $raw = json_decode((string)file_get_contents($f), true);
        if (!is_array($raw) || !isset($raw['expires_at'], $raw['value'])) {
            return null;
        }
        if (!$allowStale && time() > (int)$raw['expires_at']) {
            return null;
        }
        return ['value' => $raw['value'], 'stored_at' => $raw['stored_at'] ?? null, 'stale' => time() > (int)$raw['expires_at']];
    }

    public function set(string $key, mixed $value, int $ttlSeconds): void
    {
        @file_put_contents($this->file($key), json_encode([
            'value' => $value,
            'stored_at' => gmdate('c'),
            'expires_at' => time() + $ttlSeconds,
        ]), LOCK_EX);
    }

    /** Stale-while-revalidate: return fresh, else stale flagged, else run producer. */
    public function remember(string $key, int $ttlSeconds, callable $producer): array
    {
        $fresh = $this->get($key);
        if ($fresh) {
            return ['value' => $fresh['value'], 'cached_at' => $fresh['stored_at'], 'stale' => false];
        }
        try {
            $value = $producer();
            $this->set($key, $value, $ttlSeconds);
            return ['value' => $value, 'cached_at' => gmdate('c'), 'stale' => false];
        } catch (\Throwable $e) {
            $stale = $this->get($key, true);
            if ($stale) {
                return ['value' => $stale['value'], 'cached_at' => $stale['stored_at'], 'stale' => true];
            }
            throw $e;
        }
    }
}
