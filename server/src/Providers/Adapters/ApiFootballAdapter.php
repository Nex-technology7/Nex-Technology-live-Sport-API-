<?php
declare(strict_types=1);
namespace NexSports\Providers\Adapters;

use NexSports\Core\HttpClient;
use NexSports\Core\ProviderException;

final class ApiFootballAdapter
{
    public function __construct(private string $base, private HttpClient $http) {}

    public function isConfigured(): bool
    {
        return (bool)getenv('API_FOOTBALL_API_KEY');
    }

    private function call(string $path, array $params = []): array
    {
        if (!$this->isConfigured()) {
            throw new ProviderException('API-Football is not configured. Set API_FOOTBALL_API_KEY on the backend to enable it.', 'api-football', 503);
        }
        $url = $this->base . '/' . $path . ($params ? '?' . http_build_query($params) : '');
        $r = $this->http->getJson($url, ['x-apisports-key: ' . getenv('API_FOOTBALL_API_KEY')], 'api-football');
        return is_array($r['response'] ?? null) ? $r['response'] : [];
    }

    public function live(): array { return $this->call('fixtures', ['live' => 'all']); }
    public function fixtures(array $p): array { return $this->call('fixtures', $p); }
    public function standings(string $league, string $season): array { return $this->call('standings', ['league' => $league, 'season' => $season]); }
    public function events(string $fixture): array { return $this->call('fixtures/events', ['fixture' => $fixture]); }
    public function lineups(string $fixture): array { return $this->call('fixtures/lineups', ['fixture' => $fixture]); }
    public function statistics(string $fixture): array { return $this->call('fixtures/statistics', ['fixture' => $fixture]); }
    public function topScorers(string $league, string $season): array { return $this->call('players/topscorers', ['league' => $league, 'season' => $season]); }
    public function topAssists(string $league, string $season): array { return $this->call('players/topassists', ['league' => $league, 'season' => $season]); }
    public function transfers(string $team): array { return $this->call('transfers', ['team' => $team]); }
}
