<?php
declare(strict_types=1);
namespace NexSports\Services;

final class NormalizationService
{
    public static function statusFromTsdb(?string $raw, ?string $progress = null): string
    {
        $s = strtolower(trim((string)$raw));
        if ($s === '' && $progress) { $s = strtolower($progress); }
        return match (true) {
            str_contains($s, 'not started'), $s === 'ns', str_contains($s, 'scheduled') => 'SCHEDULED',
            str_contains($s, 'finished'), $s === 'ft', str_contains($s, 'full time'), str_contains($s, 'match finished') => 'FINISHED',
            str_contains($s, 'half'), $s === 'ht' => 'HALFTIME',
            str_contains($s, 'postpon') => 'POSTPONED',
            str_contains($s, 'cancel') => 'CANCELLED',
            str_contains($s, 'suspend') => 'SUSPENDED',
            str_contains($s, 'abandon') => 'ABANDONED',
            str_contains($s, 'extra') => 'EXTRA_TIME',
            str_contains($s, 'penal') => 'PENALTIES',
            $s === '' => 'SCHEDULED',
            default => 'LIVE',
        };
    }

    public static function tsdbEvent(array $e, string $sport, string $syncedAt): array
    {
        $score = static fn($v) => ($v === null || $v === '') ? null : (int)$v;
        return [
            'id' => 'tsdb:' . ($e['idEvent'] ?? ''),
            'sport' => $sport,
            'competition' => ['id' => 'tsdb:' . ($e['idLeague'] ?? ''), 'name' => $e['strLeague'] ?? null, 'badge' => $e['strLeagueBadge'] ?? null],
            'season' => $e['strSeason'] ?? null,
            'round' => $e['intRound'] ?? null,
            'home_team' => ['id' => 'tsdb:' . ($e['idHomeTeam'] ?? ''), 'name' => $e['strHomeTeam'] ?? null, 'badge' => $e['strHomeTeamBadge'] ?? null],
            'away_team' => ['id' => 'tsdb:' . ($e['idAwayTeam'] ?? ''), 'name' => $e['strAwayTeam'] ?? null, 'badge' => $e['strAwayTeamBadge'] ?? null],
            'home_score' => $score($e['intHomeScore'] ?? null),
            'away_score' => $score($e['intAwayScore'] ?? null),
            'status' => self::statusFromTsdb($e['strStatus'] ?? null, $e['strProgress'] ?? null),
            'status_detail' => $e['strStatus'] ?? $e['strProgress'] ?? null,
            'start_time' => isset($e['strTimestamp']) ? gmdate('c', strtotime((string)$e['strTimestamp'])) : null,
            'venue' => $e['strVenue'] ?? null,
            'source' => 'thesportsdb',
            'provider_updated_at' => $e['strTimestamp'] ?? null,
            'last_synced_at' => $syncedAt,
            'freshness' => 'provider',
        ];
    }

    public static function nhlGame(array $g, string $syncedAt): array
    {
        $state = strtoupper((string)($g['gameState'] ?? ''));
        $status = match ($state) {
            'LIVE', 'CRIT' => 'LIVE',
            'FINAL', 'OFF' => 'FINISHED',
            'PPD' => 'POSTPONED',
            default => 'SCHEDULED',
        };
        $team = static fn($t) => [
            'id' => 'nhl:' . ($t['id'] ?? ''),
            'name' => $t['name']['default'] ?? $t['commonName']['default'] ?? null,
            'abbreviation' => $t['abbrev'] ?? null,
            'badge' => $t['logo'] ?? null,
        ];
        return [
            'id' => 'nhl:' . ($g['id'] ?? ''),
            'sport' => 'hockey',
            'competition' => ['id' => 'nhl', 'name' => 'NHL'],
            'home_team' => $team($g['homeTeam'] ?? []),
            'away_team' => $team($g['awayTeam'] ?? []),
            'home_score' => $g['homeTeam']['score'] ?? null,
            'away_score' => $g['awayTeam']['score'] ?? null,
            'status' => $status,
            'status_detail' => $g['periodDescriptor']['periodType'] ?? $state,
            'start_time' => $g['startTimeUTC'] ?? null,
            'venue' => $g['venue']['default'] ?? null,
            'source' => 'nhl',
            'last_synced_at' => $syncedAt,
            'freshness' => 'provider',
        ];
    }

    public static function mlbGame(array $g, string $syncedAt): array
    {
        $state = strtolower((string)($g['status']['detailedState'] ?? ''));
        $status = match (true) {
            str_contains($state, 'progress'), str_contains($state, 'live') => 'LIVE',
            str_contains($state, 'final'), str_contains($state, 'game over') => 'FINISHED',
            str_contains($state, 'postpon') => 'POSTPONED',
            str_contains($state, 'cancel') => 'CANCELLED',
            default => 'SCHEDULED',
        };
        $team = static fn($t) => [
            'id' => 'mlb:' . ($t['team']['id'] ?? ''),
            'name' => $t['team']['name'] ?? null,
        ];
        return [
            'id' => 'mlb:' . ($g['gamePk'] ?? ''),
            'sport' => 'baseball',
            'competition' => ['id' => 'mlb', 'name' => 'MLB'],
            'home_team' => $team($g['teams']['home'] ?? []),
            'away_team' => $team($g['teams']['away'] ?? []),
            'home_score' => $g['teams']['home']['score'] ?? null,
            'away_score' => $g['teams']['away']['score'] ?? null,
            'status' => $status,
            'status_detail' => $g['status']['detailedState'] ?? null,
            'innings' => $g['linescore']['currentInningOrdinal'] ?? null,
            'start_time' => $g['gameDate'] ?? null,
            'venue' => $g['venue']['name'] ?? null,
            'source' => 'mlb',
            'last_synced_at' => $syncedAt,
            'freshness' => 'provider',
        ];
    }

    public static function tsdbTeam(array $t): array
    {
        return [
            'id' => 'tsdb:' . ($t['idTeam'] ?? ''),
            'name' => $t['strTeam'] ?? null,
            'short_name' => $t['strTeamShort'] ?? null,
            'sport' => $t['strSport'] ?? null,
            'league' => $t['strLeague'] ?? null,
            'league_id' => isset($t['idLeague']) ? 'tsdb:' . $t['idLeague'] : null,
            'formed_year' => $t['intFormedYear'] ?? null,
            'badge' => $t['strBadge'] ?? null,
            'venue' => $t['strStadium'] ?? null,
            'country' => $t['strCountry'] ?? null,
            'website' => $t['strWebsite'] ?? null,
            'description' => $t['strDescriptionEN'] ?? null,
            'source' => 'thesportsdb',
        ];
    }

    public static function tsdbPlayer(array $p): array
    {
        return [
            'id' => 'tsdb:' . ($p['idPlayer'] ?? ''),
            'name' => $p['strPlayer'] ?? null,
            'team' => $p['strTeam'] ?? null,
            'team_id' => isset($p['idTeam']) ? 'tsdb:' . $p['idTeam'] : null,
            'sport' => $p['strSport'] ?? null,
            'position' => $p['strPosition'] ?? null,
            'nationality' => $p['strNationality'] ?? null,
            'date_of_birth' => $p['dateBorn'] ?? null,
            'height' => $p['strHeight'] ?? null,
            'weight' => $p['strWeight'] ?? null,
            'photo' => $p['strThumb'] ?? $p['strCutout'] ?? null,
            'description' => $p['strDescriptionEN'] ?? null,
            'source' => 'thesportsdb',
        ];
    }
}
