<?php
declare(strict_types=1);
namespace NexSports\Providers;

use NexSports\Core\Cache;

final class ProviderHealth
{
    public function __construct(private ProviderManager $providers, private Cache $cache) {}

    /** Real connection test, cached for 5 minutes so status checks respect rate limits. */
    public function check(string $id): array
    {
        $cached = $this->cache->get('health:' . $id);
        if ($cached) {
            return $cached['value'];
        }
        $started = microtime(true);
        $status = 'active';
        $detail = 'ok';
        try {
            switch ($id) {
                case 'thesportsdb': $this->providers->adapter($id)->sports(); break;
                case 'openf1': $this->providers->adapter($id)->meetings(['year' => (int)gmdate('Y')]); break;
                case 'jolpica': $this->providers->adapter($id)->races('current'); break;
                case 'nhl': $this->providers->adapter($id)->schedule(gmdate('Y-m-d')); break;
                case 'mlb': $this->providers->adapter($id)->teams(); break;
                case 'api-football':
                    if (!$this->providers->isConfigured($id)) { $status = 'not_configured'; $detail = 'API_FOOTBALL_API_KEY not set'; break; }
                    $this->providers->adapter($id)->live(); break;
                default: $status = 'unknown'; $detail = 'unknown provider';
            }
        } catch (\Throwable $e) {
            $status = 'unavailable';
            $detail = $e->getMessage();
        }
        $result = [
            'id' => $id,
            'status' => $status,
            'detail' => $detail,
            'response_ms' => (int)round((microtime(true) - $started) * 1000),
            'checked_at' => gmdate('c'),
        ];
        $this->cache->set('health:' . $id, $result, 300);
        return $result;
    }

    public function all(): array
    {
        return array_map(fn($id) => $this->check($id), array_keys($this->providers->registry()));
    }
}
