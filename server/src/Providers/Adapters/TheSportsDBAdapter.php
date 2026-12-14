<?php
declare(strict_types=1);
namespace NexSports\Providers\Adapters;

use NexSports\Core\HttpClient;

final class TheSportsDBAdapter
{
    public function __construct(private string $base, private HttpClient $http) {}

    private function call(string $endpoint, array $params = []): mixed
    {
        $url = $this->base . '/' . $endpoint;
        if ($params) {
            $url .= '?' . http_build_query($params);
        }
        return $this->http->getJson($url, [], 'thesportsdb');
    }

    public function sports(): array { return $this->call('all_sports.php')['sports'] ?? []; }
    public function leagues(): array { return $this->call('all_leagues.php')['leagues'] ?? []; }
    public function eventsDay(string $date, string $sport): array { return $this->call('eventsday.php', ['d' => $date, 's' => $sport])['events'] ?? []; }
    public function eventsNextLeague(string $leagueId): array { return $this->call('eventsnextleague.php', ['id' => $leagueId])['events'] ?? []; }
    public function eventsPastLeague(string $leagueId): array { return $this->call('eventspastleague.php', ['id' => $leagueId])['events'] ?? []; }
    public function lookupEvent(string $id): ?array { return $this->call('lookupevent.php', ['id' => $id])['events'][0] ?? null; }
    public function lookupLeague(string $id): ?array { return $this->call('lookupleague.php', ['id' => $id])['leagues'][0] ?? null; }
    public function table(string $leagueId, ?string $season): array
    {
        $params = ['l' => $leagueId];
        if ($season) { $params['s'] = $season; }
        return $this->call('lookuptable.php', $params)['table'] ?? [];
    }
    public function searchTeams(string $q): array { $r = $this->call('searchteams.php', ['t' => $q]); return is_array($r['teams'] ?? null) ? $r['teams'] : []; }
    public function lookupTeam(string $id): ?array { return $this->call('lookupteam.php', ['id' => $id])['teams'][0] ?? null; }
    public function teamsByLeague(string $leagueId): array { $r = $this->call('lookup_all_teams.php', ['id' => $leagueId]); return is_array($r['teams'] ?? null) ? $r['teams'] : []; }
    public function searchPlayers(string $q): array { return $this->call('searchplayers.php', ['p' => $q])['player'] ?? []; }
    public function lookupPlayer(string $id): ?array { return $this->call('lookupplayer.php', ['id' => $id])['players'][0] ?? null; }
    public function playersByTeam(string $teamId): array { return $this->call('lookup_all_players.php', ['id' => $teamId])['player'] ?? []; }
    public function teamNext(string $teamId): array { return $this->call('eventsnext.php', ['id' => $teamId])['events'] ?? []; }
    public function teamLast(string $teamId): array { return $this->call('eventslast.php', ['id' => $teamId])['results'] ?? []; }
    public function eventStats(string $eventId): array { return $this->call('lookupeventstats.php', ['id' => $eventId])['eventstats'] ?? []; }
    public function eventLineup(string $eventId): array { return $this->call('lookuplineup.php', ['id' => $eventId])['lineup'] ?? []; }
    public function eventTimeline(string $eventId): array { return $this->call('lookuptimeline.php', ['id' => $eventId])['timeline'] ?? []; }
}
