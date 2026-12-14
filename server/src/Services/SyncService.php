<?php
declare(strict_types=1);
namespace NexSports\Services;

use NexSports\Core\Database;

/**
 * Persists normalized provider data into Supabase when connected.
 * Upserts are idempotent via provider_mappings (external id -> Nex id).
 */
final class SyncService
{
    public function __construct(private SportsService $sports, private Database $db) {}

    public function syncSport(string $sport, ?string $date = null): array
    {
        $date ??= gmdate('Y-m-d');
        $started = gmdate('c');
        $result = $this->sports->fixtures($sport, ['date' => $date, 'limit' => 200]);
        $matches = $result['data'];
        $persisted = 0;
        $dbReady = (bool)$this->db->pdo();
        if ($dbReady) {
            foreach ($matches as $m) {
                $this->persistMatch($sport, $m);
                $persisted++;
            }
            $this->db->execute(
                'INSERT INTO provider_sync_logs (provider_slug, sport_slug, status, records_processed, started_at, finished_at) VALUES (?, ?, ?, ?, ?, now())',
                [$matches[0]['source'] ?? 'thesportsdb', $sport, 'success', $persisted, $started]
            );
        }
        return [
            'sport' => $sport,
            'date' => $date,
            'records_fetched' => count($matches),
            'records_persisted' => $persisted,
            'database_connected' => $dbReady,
            'note' => $dbReady ? 'Persisted to Supabase.' : 'Supabase not configured; data was fetched and cached only. Set DB_* env vars to persist.',
            'synced_at' => gmdate('c'),
        ];
    }

    private function persistMatch(string $sport, array $m): void
    {
        $provider = $m['source'] ?? 'thesportsdb';
        $externalId = (string)($m['id'] ?? '');
        $homeId = $this->upsertTeam($sport, $m['home_team'] ?? [], $provider);
        $awayId = $this->upsertTeam($sport, $m['away_team'] ?? [], $provider);
        $compId = $this->upsertCompetition($sport, $m['competition'] ?? [], $provider);
        $existing = $this->db->one('SELECT entity_id FROM provider_mappings WHERE provider_slug = ? AND entity_type = ? AND external_id = ?', [$provider, 'match', $externalId]);
        if ($existing) {
            $this->db->execute(
                'UPDATE matches SET home_score = ?, away_score = ?, status = ?, status_detail = ?, start_time = ?, venue = ?, last_synced_at = now(), updated_at = now() WHERE id = ?',
                [$m['home_score'], $m['away_score'], $m['status'], $m['status_detail'] ?? null, $m['start_time'], $m['venue'] ?? null, $existing['entity_id']]
            );
            return;
        }
        $row = $this->db->one(
            'INSERT INTO matches (sport_slug, competition_id, home_team_id, away_team_id, home_score, away_score, status, status_detail, start_time, venue, source_provider, last_synced_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, now()) RETURNING id',
            [$sport, $compId, $homeId, $awayId, $m['home_score'], $m['away_score'], $m['status'], $m['status_detail'] ?? null, $m['start_time'], $m['venue'] ?? null, $provider]
        );
        if ($row) {
            $this->db->execute('INSERT INTO provider_mappings (provider_slug, entity_type, external_id, entity_id) VALUES (?, ?, ?, ?)', [$provider, 'match', $externalId, $row['id']]);
        }
    }

    private function upsertTeam(string $sport, array $team, string $provider): ?int
    {
        if (empty($team['name'])) { return null; }
        $externalId = (string)($team['id'] ?? $team['name']);
        $existing = $this->db->one('SELECT entity_id FROM provider_mappings WHERE provider_slug = ? AND entity_type = ? AND external_id = ?', [$provider, 'team', $externalId]);
        if ($existing) { return (int)$existing['entity_id']; }
        $row = $this->db->one('INSERT INTO teams (sport_slug, name, badge_url) VALUES (?, ?, ?) RETURNING id', [$sport, $team['name'], $team['badge'] ?? null]);
        if ($row) {
            $this->db->execute('INSERT INTO provider_mappings (provider_slug, entity_type, external_id, entity_id) VALUES (?, ?, ?, ?)', [$provider, 'team', $externalId, $row['id']]);
            return (int)$row['id'];
        }
        return null;
    }

    private function upsertCompetition(string $sport, array $comp, string $provider): ?int
    {
        if (empty($comp['name'])) { return null; }
        $externalId = (string)($comp['id'] ?? $comp['name']);
        $existing = $this->db->one('SELECT entity_id FROM provider_mappings WHERE provider_slug = ? AND entity_type = ? AND external_id = ?', [$provider, 'competition', $externalId]);
        if ($existing) { return (int)$existing['entity_id']; }
        $row = $this->db->one('INSERT INTO competitions (sport_slug, name, badge_url) VALUES (?, ?, ?) RETURNING id', [$sport, $comp['name'], $comp['badge'] ?? null]);
        if ($row) {
            $this->db->execute('INSERT INTO provider_mappings (provider_slug, entity_type, external_id, entity_id) VALUES (?, ?, ?, ?)', [$provider, 'competition', $externalId, $row['id']]);
            return (int)$row['id'];
        }
        return null;
    }
}
