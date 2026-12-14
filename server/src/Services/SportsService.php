<?php
declare(strict_types=1);
namespace NexSports\Services;

use NexSports\Core\Cache;
use NexSports\Core\ProviderException;
use NexSports\Providers\ProviderManager;

/**
 * Real-data sports service. Reads through cache -> provider adapters,
 * normalizes, and never fabricates scores or statistics.
 * When Supabase is connected, SyncService persists the same normalized
 * records; this service remains the live read path with cache fallback.
 */
final class SportsService
{
    public function __construct(
        private ProviderManager $providers,
        private Cache $cache,
        private array $appConfig,
    ) {}

    private function tsdb() { return $this->providers->adapter('thesportsdb'); }
    private function providerSport(string $sport): ?string { return $this->appConfig['sports'][$sport]['provider_sport'] ?? null; }

    public function sports(): array
    {
        $active = ['football', 'basketball', 'tennis', 'cricket', 'hockey', 'american-football', 'baseball', 'formula-1', 'rugby', 'volleyball', 'golf', 'mma', 'boxing', 'athletics', 'cycling', 'handball', 'esports'];
        $out = [];
        foreach ($this->appConfig['sports'] as $slug => $s) {
            $out[] = [
                'slug' => $slug,
                'name' => $s['name'],
                'active' => in_array($slug, $active, true),
                'providers' => $this->providersForSport($slug),
                'capabilities' => $this->capabilitiesForSport($slug),
            ];
        }
        return $out;
    }

    public function providersForSport(string $sport): array
    {
        $out = [];
        foreach ($this->providers->publicList() as $p) {
            if (in_array($sport, $p['sports'], true) && $p['status'] !== 'disabled') {
                $out[] = $p['id'];
            }
        }
        return $out;
    }

    public function capabilitiesForSport(string $sport): array
    {
        $base = ['fixtures', 'results', 'live'];
        return match ($sport) {
            'football' => array_merge($base, ['standings', 'teams', 'players', 'leagues', 'events', 'statistics', 'lineups']),
            'formula-1' => ['races', 'results', 'qualifying', 'drivers', 'constructors', 'standings', 'circuits', 'sessions', 'laps', 'pitstops'],
            'hockey' => array_merge($base, ['standings', 'teams']),
            'baseball' => array_merge($base, ['standings', 'teams', 'innings']),
            'basketball', 'cricket' => array_merge($base, ['standings', 'teams', 'players']),
            'tennis' => array_merge($base, ['tournaments', 'players']),
            default => array_merge($base, ['teams', 'players']),
        };
    }

    private function cached(string $key, int $ttl, callable $producer): array
    {
        $r = $this->cache->remember($key, $ttl, $producer);
        return ['data' => $r['value'], 'cached_at' => $r['cached_at'], 'stale' => $r['stale']];
    }

    public function fixtures(string $sport, array $filters = []): array
    {
        $date = $filters['date'] ?? gmdate('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$date)) {
            throw new \InvalidArgumentException('date must be YYYY-MM-DD');
        }
        $ttl = $this->appConfig['cache_ttl']['fixtures'];
        $league = $filters['league'] ?? null;
        $result = $this->cached("fixtures:$sport:$date:" . ($league ?? ''), $ttl, function () use ($sport, $date, $league) {
            $syncedAt = gmdate('c');
            if ($sport === 'hockey' && !$league) {
                $games = $this->providers->adapter('nhl')->schedule($date);
                return array_map(static fn($g) => NormalizationService::nhlGame($g, $syncedAt), $games);
            }
            if ($sport === 'baseball' && !$league) {
                $games = $this->providers->adapter('mlb')->schedule($date);
                return array_map(static fn($g) => NormalizationService::mlbGame($g, $syncedAt), $games);
            }
            if ($league) {
                $events = $this->tsdb()->eventsNextLeague((string)$league);
            } else {
                $ps = $this->providerSport($sport);
                if (!$ps) { throw new ProviderException("No provider configured for sport: $sport", '', 503); }
                $events = $this->tsdb()->eventsDay($date, $ps);
            }
            return array_map(static fn($e) => NormalizationService::tsdbEvent($e, $sport, $syncedAt), $events);
        });
        return $this->filterMatches($result, $filters);
    }

    public function results(string $sport, array $filters = []): array
    {
        $date = $filters['date'] ?? gmdate('Y-m-d', strtotime('-1 day'));
        $league = $filters['league'] ?? null;
        $result = $this->cached("results:$sport:$date:" . ($league ?? ''), $this->appConfig['cache_ttl']['history'], function () use ($sport, $date, $league) {
            $syncedAt = gmdate('c');
            if ($sport === 'hockey' && !$league) {
                return array_map(static fn($g) => NormalizationService::nhlGame($g, $syncedAt), $this->providers->adapter('nhl')->schedule($date));
            }
            if ($sport === 'baseball' && !$league) {
                return array_map(static fn($g) => NormalizationService::mlbGame($g, $syncedAt), $this->providers->adapter('mlb')->schedule($date));
            }
            $events = $league
                ? $this->tsdb()->eventsPastLeague((string)$league)
                : $this->tsdb()->eventsDay($date, (string)$this->providerSport($sport));
            return array_map(static fn($e) => NormalizationService::tsdbEvent($e, $sport, $syncedAt), $events);
        });
        $finished = array_values(array_filter($result['data'], static fn($m) => in_array($m['status'], ['FINISHED'], true) || ($m['home_score'] !== null)));
        $result['data'] = $finished;
        return $this->filterMatches($result, $filters);
    }

    public function live(string $sport): array
    {
        $today = gmdate('Y-m-d');
        $result = $this->cached("live:$sport", $this->appConfig['cache_ttl']['live'], function () use ($sport, $today) {
            $syncedAt = gmdate('c');
            if ($sport === 'football' && $this->providers->isConfigured('api-football')) {
                $rows = $this->providers->adapter('api-football')->live();
                return array_map(static fn($r) => [
                    'id' => 'apifootball:' . ($r['fixture']['id'] ?? ''),
                    'sport' => 'football',
                    'competition' => ['name' => $r['league']['name'] ?? null, 'badge' => $r['league']['logo'] ?? null],
                    'home_team' => ['name' => $r['teams']['home']['name'] ?? null, 'badge' => $r['teams']['home']['logo'] ?? null],
                    'away_team' => ['name' => $r['teams']['away']['name'] ?? null, 'badge' => $r['teams']['away']['logo'] ?? null],
                    'home_score' => $r['goals']['home'] ?? null,
                    'away_score' => $r['goals']['away'] ?? null,
                    'status' => 'LIVE',
                    'status_detail' => $r['fixture']['status']['long'] ?? null,
                    'minute' => $r['fixture']['status']['elapsed'] ?? null,
                    'start_time' => $r['fixture']['date'] ?? null,
                    'source' => 'api-football',
                    'last_synced_at' => $syncedAt,
                    'freshness' => 'provider',
                ], $rows);
            }
            if ($sport === 'hockey') {
                return array_map(static fn($g) => NormalizationService::nhlGame($g, $syncedAt), $this->providers->adapter('nhl')->schedule($today));
            }
            if ($sport === 'baseball') {
                return array_map(static fn($g) => NormalizationService::mlbGame($g, $syncedAt), $this->providers->adapter('mlb')->schedule($today));
            }
            $ps = $this->providerSport($sport);
            if (!$ps) { throw new ProviderException("No provider configured for sport: $sport", '', 503); }
            $events = $this->tsdb()->eventsDay($today, $ps);
            return array_map(static fn($e) => NormalizationService::tsdbEvent($e, $sport, $syncedAt), $events);
        });
        $live = array_values(array_filter($result['data'], static fn($m) => in_array($m['status'], ['LIVE', 'HALFTIME', 'IN_PROGRESS', 'EXTRA_TIME', 'PENALTIES', 'BREAK'], true)));
        $result['data'] = $live;
        $result['note'] = $live ? null : 'No matches are live right now according to the configured providers.';
        return $result;
    }

    public function match(string $sport, string $id): ?array
    {
        $syncedAt = gmdate('c');
        if (str_starts_with($id, 'nhl:')) {
            $g = $this->providers->adapter('nhl')->game(substr($id, 4));
            return $g ? ['raw' => $g, 'source' => 'nhl', 'last_synced_at' => $syncedAt] : null;
        }
        $rawId = str_starts_with($id, 'tsdb:') ? substr($id, 5) : $id;
        $e = $this->tsdb()->lookupEvent($rawId);
        return $e ? NormalizationService::tsdbEvent($e, $sport, $syncedAt) : null;
    }

    public function matchEvents(string $id): array
    {
        if ($this->providers->isConfigured('api-football') && str_starts_with($id, 'apifootball:')) {
            return $this->providers->adapter('api-football')->events(substr($id, 12));
        }
        $rawId = str_starts_with($id, 'tsdb:') ? substr($id, 5) : $id;
        return $this->tsdb()->eventTimeline($rawId);
    }

    public function matchStatistics(string $id): array
    {
        if ($this->providers->isConfigured('api-football') && str_starts_with($id, 'apifootball:')) {
            return $this->providers->adapter('api-football')->statistics(substr($id, 12));
        }
        $rawId = str_starts_with($id, 'tsdb:') ? substr($id, 5) : $id;
        return $this->tsdb()->eventStats($rawId);
    }

    public function matchLineups(string $id): array
    {
        if ($this->providers->isConfigured('api-football') && str_starts_with($id, 'apifootball:')) {
            return $this->providers->adapter('api-football')->lineups(substr($id, 12));
        }
        $rawId = str_starts_with($id, 'tsdb:') ? substr($id, 5) : $id;
        return $this->tsdb()->eventLineup($rawId);
    }

    public function standings(string $sport, array $filters): array
    {
        if ($sport === 'hockey' && empty($filters['league'])) {
            return $this->cached('standings:nhl', $this->appConfig['cache_ttl']['standings'], fn() => array_map(static fn($t) => [
                'rank' => $t['leagueSequence'] ?? $t['conferenceSequence'] ?? null,
                'team' => $t['teamName']['default'] ?? null,
                'division' => $t['divisionName'] ?? null,
                'conference' => $t['conferenceName'] ?? null,
                'played' => $t['gamesPlayed'] ?? null,
                'wins' => $t['wins'] ?? null,
                'losses' => $t['losses'] ?? null,
                'points' => $t['points'] ?? null,
                'source' => 'nhl',
            ], $this->providers->adapter('nhl')->standings()));
        }
        if ($sport === 'baseball' && empty($filters['league'])) {
            return $this->cached('standings:mlb', $this->appConfig['cache_ttl']['standings'], fn() => $this->providers->adapter('mlb')->standings());
        }
        $league = $filters['league'] ?? null;
        if (!$league) {
            throw new \InvalidArgumentException('standings requires a league parameter (provider league id, e.g. league=4328 for the English Premier League). Use /api/' . $sport . '/leagues to find ids.');
        }
        $season = $filters['season'] ?? null;
        return $this->cached("standings:$sport:$league:" . ($season ?? ''), $this->appConfig['cache_ttl']['standings'], function () use ($league, $season) {
            $rows = $this->tsdb()->table((string)$league, $season ? (string)$season : null);
            return array_map(static fn($r) => [
                'rank' => isset($r['intRank']) ? (int)$r['intRank'] : null,
                'team' => ['id' => 'tsdb:' . ($r['idTeam'] ?? ''), 'name' => $r['strTeam'] ?? null, 'badge' => $r['strBadge'] ?? null],
                'played' => isset($r['intPlayed']) && $r['intPlayed'] !== '' ? (int)$r['intPlayed'] : null,
                'won' => isset($r['intWin']) && $r['intWin'] !== '' ? (int)$r['intWin'] : null,
                'drawn' => isset($r['intDraw']) && $r['intDraw'] !== '' ? (int)$r['intDraw'] : null,
                'lost' => isset($r['intLoss']) && $r['intLoss'] !== '' ? (int)$r['intLoss'] : null,
                'goals_for' => isset($r['intGoalsFor']) && $r['intGoalsFor'] !== '' ? (int)$r['intGoalsFor'] : null,
                'goals_against' => isset($r['intGoalsAgainst']) && $r['intGoalsAgainst'] !== '' ? (int)$r['intGoalsAgainst'] : null,
                'points' => isset($r['intPoints']) && $r['intPoints'] !== '' ? (int)$r['intPoints'] : null,
                'form' => $r['strForm'] ?? null,
                'source' => 'thesportsdb',
            ], $rows);
        });
    }

    public function leagues(string $sport): array
    {
        return $this->cached("leagues:$sport", $this->appConfig['cache_ttl']['competition'], function () use ($sport) {
            $ps = $this->providerSport($sport);
            $rows = $this->tsdb()->leagues();
            $filtered = array_values(array_filter($rows, static fn($l) => ($l['strSport'] ?? '') === $ps));
            return array_map(static fn($l) => [
                'id' => 'tsdb:' . ($l['idLeague'] ?? ''),
                'provider_id' => $l['idLeague'] ?? null,
                'name' => $l['strLeague'] ?? null,
                'sport' => $sport,
                'source' => 'thesportsdb',
                'note' => 'Free-tier league list is truncated by the provider; search teams to discover more competitions.',
            ], $filtered);
        });
    }

    public function league(string $id): ?array
    {
        $rawId = str_starts_with($id, 'tsdb:') ? substr($id, 5) : $id;
        $l = $this->tsdb()->lookupLeague($rawId);
        if (!$l) { return null; }
        return [
            'id' => 'tsdb:' . ($l['idLeague'] ?? ''),
            'name' => $l['strLeague'] ?? null,
            'sport' => $l['strSport'] ?? null,
            'country' => $l['strCountry'] ?? null,
            'badge' => $l['strBadge'] ?? null,
            'description' => $l['strDescriptionEN'] ?? null,
            'current_season' => $l['strCurrentSeason'] ?? null,
            'formed_year' => $l['intFormedYear'] ?? null,
            'website' => $l['strWebsite'] ?? null,
            'source' => 'thesportsdb',
        ];
    }

    public function teams(string $sport, array $filters): array
    {
        if ($sport === 'baseball' && empty($filters['search']) && empty($filters['league'])) {
            return $this->cached('teams:mlb', $this->appConfig['cache_ttl']['team'], fn() => array_map(static fn($t) => [
                'id' => 'mlb:' . ($t['id'] ?? ''), 'name' => $t['name'] ?? null,
                'league' => $t['league']['name'] ?? null, 'division' => $t['division']['name'] ?? null,
                'venue' => $t['venue']['name'] ?? null, 'source' => 'mlb',
            ], $this->providers->adapter('mlb')->teams()));
        }
        if (!empty($filters['league'])) {
            $league = (string)$filters['league'];
            return $this->cached("teams:league:$league", $this->appConfig['cache_ttl']['team'], fn() => array_map(
                static fn($t) => NormalizationService::tsdbTeam($t),
                $this->tsdb()->teamsByLeague($league)
            ));
        }
        $q = trim((string)($filters['search'] ?? ''));
        if ($q === '') {
            throw new \InvalidArgumentException('teams requires a search parameter (e.g. ?search=Arsenal) or a league id (?league=4328).');
        }
        return $this->cached("teams:search:$q", $this->appConfig['cache_ttl']['team'], function () use ($q, $sport) {
            $ps = $this->providerSport($sport);
            $rows = array_filter($this->tsdb()->searchTeams($q), static fn($t) => ($t['strSport'] ?? '') === $ps);
            return array_map(static fn($t) => NormalizationService::tsdbTeam($t), array_values($rows));
        });
    }

    public function team(string $id): ?array
    {
        $rawId = str_starts_with($id, 'tsdb:') ? substr($id, 5) : $id;
        $t = $this->tsdb()->lookupTeam($rawId);
        return $t ? NormalizationService::tsdbTeam($t) : null;
    }

    public function teamPlayers(string $id): array
    {
        $rawId = str_starts_with($id, 'tsdb:') ? substr($id, 5) : $id;
        return array_map(static fn($p) => NormalizationService::tsdbPlayer($p), $this->tsdb()->playersByTeam($rawId));
    }

    public function players(string $sport, array $filters): array
    {
        $q = trim((string)($filters['search'] ?? ''));
        if ($q === '' && !empty($filters['team'])) {
            return ['data' => $this->teamPlayers((string)$filters['team']), 'cached_at' => gmdate('c'), 'stale' => false];
        }
        if ($q === '') {
            throw new \InvalidArgumentException('players requires a search parameter (e.g. ?search=Mbappe) or a team id.');
        }
        return $this->cached("players:search:$q", $this->appConfig['cache_ttl']['player'], function () use ($q, $sport) {
            $ps = $this->providerSport($sport);
            $rows = array_filter($this->tsdb()->searchPlayers($q), static fn($p) => ($p['strSport'] ?? '') === $ps);
            return array_map(static fn($p) => NormalizationService::tsdbPlayer($p), array_values($rows));
        });
    }

    public function player(string $id): ?array
    {
        $rawId = str_starts_with($id, 'tsdb:') ? substr($id, 5) : $id;
        $p = $this->tsdb()->lookupPlayer($rawId);
        return $p ? NormalizationService::tsdbPlayer($p) : null;
    }

    /** Head-to-head from real recent results of team1 filtered to meetings with team2. */
    public function headToHead(array $filters): array
    {
        $team1 = trim((string)($filters['team1'] ?? ''));
        $team2 = trim((string)($filters['team2'] ?? ''));
        if ($team1 === '' || $team2 === '') {
            throw new \InvalidArgumentException('team1 and team2 parameters are required (team names).');
        }
        return $this->cached('h2h:' . strtolower($team1 . '|' . $team2), $this->appConfig['cache_ttl']['history'], function () use ($team1, $team2) {
            $teams = $this->tsdb()->searchTeams($team1);
            if (!$teams) {
                throw new ProviderException("Team not found: $team1", 'thesportsdb', 404);
            }
            $syncedAt = gmdate('c');
            $events = $this->tsdb()->teamLast((string)$teams[0]['idTeam']);
            $meetings = array_filter($events, static fn($e) => str_contains(strtolower((string)($e['strHomeTeam'] ?? '')), strtolower($team2)) || str_contains(strtolower((string)($e['strAwayTeam'] ?? '')), strtolower($team2)));
            return array_map(static fn($e) => NormalizationService::tsdbEvent($e, 'football', $syncedAt), array_values($meetings));
        });
    }

    public function topScorers(array $filters): array
    {
        if (!$this->providers->isConfigured('api-football')) {
            throw new ProviderException('Top scorers require API-Football, which is not configured on this deployment. Configure API_FOOTBALL_API_KEY to enable this endpoint.', 'api-football', 503);
        }
        $league = $filters['league'] ?? throw new \InvalidArgumentException('league parameter is required');
        $season = $filters['season'] ?? gmdate('Y');
        return $this->providers->adapter('api-football')->topScorers((string)$league, (string)$season);
    }

    public function topAssists(array $filters): array
    {
        if (!$this->providers->isConfigured('api-football')) {
            throw new ProviderException('Top assists require API-Football, which is not configured on this deployment. Configure API_FOOTBALL_API_KEY to enable this endpoint.', 'api-football', 503);
        }
        $league = $filters['league'] ?? throw new \InvalidArgumentException('league parameter is required');
        $season = $filters['season'] ?? gmdate('Y');
        return $this->providers->adapter('api-football')->topAssists((string)$league, (string)$season);
    }

    public function transfers(array $filters): array
    {
        if (!$this->providers->isConfigured('api-football')) {
            throw new ProviderException('Transfers require API-Football, which is not configured on this deployment. Configure API_FOOTBALL_API_KEY to enable this endpoint.', 'api-football', 503);
        }
        $team = $filters['team'] ?? throw new \InvalidArgumentException('team parameter is required');
        return $this->providers->adapter('api-football')->transfers((string)$team);
    }

    // ---- Formula 1 ----
    public function f1(string $resource, array $filters): array
    {
        $season = (string)($filters['season'] ?? 'current');
        $jolpica = $this->providers->adapter('jolpica');
        $openf1 = $this->providers->adapter('openf1');
        $year = $season === 'current' ? (int)gmdate('Y') : (int)$season;
        return match ($resource) {
            'races' => $this->cached("f1:races:$season", 3600, fn() => array_map(static fn($r) => [
                'season' => $r['season'] ?? null, 'round' => isset($r['round']) ? (int)$r['round'] : null,
                'name' => $r['raceName'] ?? null, 'date' => $r['date'] ?? null, 'time' => $r['time'] ?? null,
                'circuit' => $r['Circuit']['circuitName'] ?? null,
                'locality' => $r['Circuit']['Location']['locality'] ?? null,
                'country' => $r['Circuit']['Location']['country'] ?? null,
                'source' => 'jolpica',
            ], $jolpica->races($season))),
            'results' => $this->cached("f1:results:$season", 3600, fn() => $jolpica->results($season, $filters['round'] ?? null)),
            'qualifying' => $this->cached("f1:qualifying:$season", 3600, fn() => $jolpica->qualifying($season)),
            'drivers' => $this->cached("f1:drivers:$season", 86400, fn() => array_map(static fn($d) => [
                'id' => $d['driverId'] ?? null, 'code' => $d['code'] ?? null,
                'name' => trim(($d['givenName'] ?? '') . ' ' . ($d['familyName'] ?? '')),
                'nationality' => $d['nationality'] ?? null, 'date_of_birth' => $d['dateOfBirth'] ?? null,
                'permanent_number' => $d['permanentNumber'] ?? null, 'source' => 'jolpica',
            ], $jolpica->drivers($season))),
            'constructors' => $this->cached("f1:constructors:$season", 86400, fn() => $jolpica->constructors($season)),
            'circuits' => $this->cached("f1:circuits:$season", 86400, fn() => $jolpica->circuits($season)),
            'standings' => $this->cached("f1:standings:$season", 3600, fn() => [
                'drivers' => array_map(static fn($d) => [
                    'position' => (int)($d['position'] ?? 0), 'points' => (float)($d['points'] ?? 0), 'wins' => (int)($d['wins'] ?? 0),
                    'driver' => trim(($d['Driver']['givenName'] ?? '') . ' ' . ($d['Driver']['familyName'] ?? '')),
                    'code' => $d['Driver']['code'] ?? null,
                    'constructor' => $d['Constructors'][0]['name'] ?? null,
                ], $jolpica->driverStandings($season)),
                'constructors' => array_map(static fn($c) => [
                    'position' => (int)($c['position'] ?? 0), 'points' => (float)($c['points'] ?? 0), 'wins' => (int)($c['wins'] ?? 0),
                    'constructor' => $c['Constructor']['name'] ?? null,
                ], $jolpica->constructorStandings($season)),
            ]),
            'sessions' => $this->cached("f1:sessions:$year", 3600, fn() => $openf1->sessions(['year' => $year])),
            'laps' => $this->f1Laps($filters),
            'pitstops' => $this->f1Pitstops($filters),
            default => throw new \InvalidArgumentException("Unknown Formula 1 resource: $resource"),
        };
    }

    private function f1Laps(array $filters): array
    {
        if (!empty($filters['session_key'])) {
            return $this->cached('f1:laps:' . $filters['session_key'] . ':' . ($filters['driver_number'] ?? ''), 3600,
                fn() => $this->providers->adapter('openf1')->laps(array_filter(['session_key' => $filters['session_key'], 'driver_number' => $filters['driver_number'] ?? null])));
        }
        $season = (string)($filters['season'] ?? 'current');
        $round = (string)($filters['round'] ?? throw new \InvalidArgumentException('laps requires session_key (OpenF1) or season+round (Jolpica)'));
        return $this->cached("f1:laps:$season:$round", 86400, fn() => $this->providers->adapter('jolpica')->laps($season, $round));
    }

    private function f1Pitstops(array $filters): array
    {
        if (!empty($filters['session_key'])) {
            return $this->cached('f1:pit:' . $filters['session_key'], 3600,
                fn() => $this->providers->adapter('openf1')->pit(['session_key' => $filters['session_key']]));
        }
        $season = (string)($filters['season'] ?? 'current');
        $round = (string)($filters['round'] ?? throw new \InvalidArgumentException('pitstops requires session_key (OpenF1) or season+round (Jolpica)'));
        return $this->cached("f1:pit:$season:$round", 86400, fn() => $this->providers->adapter('jolpica')->pitstops($season, $round));
    }

    // ---- Universal ----
    public function universal(string $kind, array $filters): array
    {
        $sports = !empty($filters['sport']) ? [(string)$filters['sport']] : ['football', 'basketball', 'cricket', 'hockey', 'baseball', 'tennis'];
        $all = [];
        $errors = [];
        foreach ($sports as $sport) {
            try {
                $r = match ($kind) {
                    'live' => $this->live($sport),
                    'fixtures' => $this->fixtures($sport, $filters),
                    'results' => $this->results($sport, $filters),
                    default => throw new \InvalidArgumentException("Unknown universal kind: $kind"),
                };
                $all = array_merge($all, $r['data']);
            } catch (\Throwable $e) {
                $errors[$sport] = $e->getMessage();
            }
        }
        return ['data' => $all, 'cached_at' => gmdate('c'), 'stale' => false, 'errors' => $errors];
    }

    private function filterMatches(array $result, array $filters): array
    {
        $data = $result['data'];
        if (!empty($filters['team'])) {
            $q = strtolower((string)$filters['team']);
            $data = array_values(array_filter($data, static fn($m) => str_contains(strtolower((string)($m['home_team']['name'] ?? '')), $q) || str_contains(strtolower((string)($m['away_team']['name'] ?? '')), $q) || ($m['home_team']['id'] ?? '') === $filters['team'] || ($m['away_team']['id'] ?? '') === $filters['team']));
        }
        if (!empty($filters['status'])) {
            $data = array_values(array_filter($data, static fn($m) => ($m['status'] ?? '') === strtoupper((string)$filters['status'])));
        }
        if (!empty($filters['search'])) {
            $q = strtolower((string)$filters['search']);
            $data = array_values(array_filter($data, static fn($m) => str_contains(strtolower(json_encode($m) ?: ''), $q)));
        }
        $limit = max(1, min(200, (int)($filters['limit'] ?? 50)));
        $page = max(1, (int)($filters['page'] ?? 1));
        $result['total'] = count($data);
        $result['page'] = $page;
        $result['per_page'] = $limit;
        $result['data'] = array_slice($data, ($page - 1) * $limit, $limit);
        return $result;
    }
}
