<?php
declare(strict_types=1);
namespace NexSports\Providers;

use NexSports\Core\Database;
use NexSports\Core\HttpClient;
use NexSports\Providers\Adapters\ApiFootballAdapter;
use NexSports\Providers\Adapters\JolpicaAdapter;
use NexSports\Providers\Adapters\MlbAdapter;
use NexSports\Providers\Adapters\NhlAdapter;
use NexSports\Providers\Adapters\OpenF1Adapter;
use NexSports\Providers\Adapters\TheSportsDBAdapter;

final class ProviderManager
{
    private array $adapters;

    public function __construct(private array $registry, private Database $db)
    {
        $http = new HttpClient();
        $this->adapters = [
            'thesportsdb' => new TheSportsDBAdapter($registry['thesportsdb']['base_url'], $http),
            'openf1' => new OpenF1Adapter($registry['openf1']['base_url'], $http),
            'jolpica' => new JolpicaAdapter($registry['jolpica']['base_url'], $http),
            'nhl' => new NhlAdapter($registry['nhl']['base_url'], $http),
            'mlb' => new MlbAdapter($registry['mlb']['base_url'], $http),
            'api-football' => new ApiFootballAdapter($registry['api-football']['base_url'], $http),
        ];
    }

    public function adapter(string $id): mixed { return $this->adapters[$id] ?? null; }
    public function registry(): array { return $this->registry; }

    public function isConfigured(string $id): bool
    {
        if ($id === 'api-football') {
            return (bool)getenv('API_FOOTBALL_API_KEY');
        }
        return isset($this->registry[$id]);
    }

    /** Public-safe provider list: never includes credentials or backend URLs. */
    public function publicList(): array
    {
        $overrides = $this->dbOverrides();
        $out = [];
        foreach ($this->registry as $id => $p) {
            $enabled = $overrides[$id]['enabled'] ?? true;
            $out[] = [
                'id' => $id,
                'name' => $p['name'],
                'status' => !$enabled ? 'disabled' : ($this->isConfigured($id) ? 'active' : 'not_configured'),
                'sports' => $p['sports'],
                'capabilities' => $p['capabilities'],
                'live_data' => $p['live_data'],
                'limitations' => $p['limitations'],
                'documentation' => $p['documentation'],
                'priority' => $overrides[$id]['priority'] ?? $p['priority'],
            ];
        }
        return $out;
    }

    public function publicOne(string $id): ?array
    {
        foreach ($this->publicList() as $p) {
            if ($p['id'] === $id) { return $p; }
        }
        return null;
    }

    private function dbOverrides(): array
    {
        $rows = $this->db->query('SELECT slug, enabled, priority FROM providers');
        $out = [];
        foreach ($rows as $r) {
            $out[$r['slug']] = ['enabled' => (bool)$r['enabled'], 'priority' => (int)$r['priority']];
        }
        return $out;
    }
}
