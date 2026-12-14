<?php
declare(strict_types=1);
namespace NexSports\Providers\Adapters;

use NexSports\Core\HttpClient;

final class MlbAdapter
{
    public function __construct(private string $base, private HttpClient $http) {}

    public function schedule(string $date): array
    {
        $r = $this->http->getJson($this->base . '/schedule?sportId=1&date=' . urlencode($date) . '&hydrate=linescore,team', [], 'mlb');
        return $r['dates'][0]['games'] ?? [];
    }

    public function standings(): array
    {
        $r = $this->http->getJson($this->base . '/standings?leagueId=103,104&season=' . gmdate('Y'), [], 'mlb');
        return $r['records'] ?? [];
    }

    public function teams(): array
    {
        $r = $this->http->getJson($this->base . '/teams?sportId=1', [], 'mlb');
        return $r['teams'] ?? [];
    }
}
