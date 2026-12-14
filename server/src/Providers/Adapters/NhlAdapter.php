<?php
declare(strict_types=1);
namespace NexSports\Providers\Adapters;

use NexSports\Core\HttpClient;

final class NhlAdapter
{
    public function __construct(private string $base, private HttpClient $http) {}

    public function schedule(string $date): array
    {
        $r = $this->http->getJson($this->base . '/schedule/' . $date, [], 'nhl');
        foreach (($r['gameWeek'] ?? []) as $day) {
            if (($day['date'] ?? '') === $date) {
                return $day['games'] ?? [];
            }
        }
        return [];
    }

    public function standings(): array
    {
        $r = $this->http->getJson($this->base . '/standings/now', [], 'nhl');
        return $r['standings'] ?? [];
    }

    public function game(string $id): ?array
    {
        $r = $this->http->getJson($this->base . '/gamecenter/' . $id . '/landing', [], 'nhl');
        return is_array($r) ? $r : null;
    }
}
