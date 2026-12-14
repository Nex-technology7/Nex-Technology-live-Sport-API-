<?php
declare(strict_types=1);
namespace NexSports\Providers\Adapters;

use NexSports\Core\HttpClient;

final class OpenF1Adapter
{
    private const ALLOWED = ['year', 'meeting_key', 'session_key', 'session_name', 'session_type', 'country_name', 'driver_number', 'lap_number', 'date_start', 'date_end'];

    public function __construct(private string $base, private HttpClient $http) {}

    private function call(string $resource, array $params = []): array
    {
        $params = array_intersect_key($params, array_flip(self::ALLOWED));
        $url = $this->base . '/' . $resource;
        if ($params) { $url .= '?' . http_build_query($params); }
        $r = $this->http->getJson($url, [], 'openf1');
        return is_array($r) ? $r : [];
    }

    public function meetings(array $p = []): array { return $this->call('meetings', $p); }
    public function sessions(array $p = []): array { return $this->call('sessions', $p); }
    public function drivers(array $p = []): array { return $this->call('drivers', $p); }
    public function laps(array $p = []): array { return $this->call('laps', $p); }
    public function pit(array $p = []): array { return $this->call('pit', $p); }
    public function positions(array $p = []): array { return $this->call('position', $p); }
    public function intervals(array $p = []): array { return $this->call('intervals', $p); }
    public function weather(array $p = []): array { return $this->call('weather', $p); }
    public function raceControl(array $p = []): array { return $this->call('race_control', $p); }
    public function latestSession(): ?array
    {
        $sessions = $this->sessions(['session_name' => 'Race', 'year' => (int)gmdate('Y')]);
        $now = time();
        $past = array_filter($sessions, static fn($s) => strtotime((string)($s['date_start'] ?? '')) <= $now);
        return $past ? end($past) : ($sessions[0] ?? null);
    }
}
