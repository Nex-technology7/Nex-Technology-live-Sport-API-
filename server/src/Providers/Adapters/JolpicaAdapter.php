<?php
declare(strict_types=1);
namespace NexSports\Providers\Adapters;

use NexSports\Core\HttpClient;

final class JolpicaAdapter
{
    public function __construct(private string $base, private HttpClient $http) {}

    private function mr(string $path): array
    {
        $r = $this->http->getJson($this->base . '/' . $path, [], 'jolpica');
        return is_array($r['MRData'] ?? null) ? $r['MRData'] : [];
    }

    public function races(string $season = 'current'): array { return $this->mr("$season/races.json?limit=100")['RaceTable']['Races'] ?? []; }
    public function results(string $season = 'current', ?string $round = null): array
    {
        $path = $round ? "$season/$round/results.json" : "$season/results.json?limit=100";
        return $this->mr($path)['RaceTable']['Races'] ?? [];
    }
    public function qualifying(string $season = 'current'): array { return $this->mr("$season/qualifying.json?limit=100")['RaceTable']['Races'] ?? []; }
    public function driverStandings(string $season = 'current'): array { return $this->mr("$season/driverStandings.json")['StandingsTable']['StandingsLists'][0]['DriverStandings'] ?? []; }
    public function constructorStandings(string $season = 'current'): array { return $this->mr("$season/constructorStandings.json")['StandingsTable']['StandingsLists'][0]['ConstructorStandings'] ?? []; }
    public function drivers(string $season = 'current'): array { return $this->mr("$season/drivers.json?limit=100")['DriverTable']['Drivers'] ?? []; }
    public function constructors(string $season = 'current'): array { return $this->mr("$season/constructors.json?limit=100")['ConstructorTable']['Constructors'] ?? []; }
    public function circuits(string $season = 'current'): array { return $this->mr("$season/circuits.json?limit=100")['CircuitTable']['Circuits'] ?? []; }
    public function laps(string $season, string $round): array { return $this->mr("$season/$round/laps.json?limit=100")['RaceTable']['Races'][0]['Laps'] ?? []; }
    public function pitstops(string $season, string $round): array { return $this->mr("$season/$round/pitstops.json?limit=100")['RaceTable']['Races'][0]['PitStops'] ?? []; }
}
