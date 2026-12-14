-- Seed sports + providers, then Row Level Security.
-- The PHP backend connects server-side (service role / direct Postgres);
-- RLS protects user-owned rows if the anon key is ever used client-side.

insert into sports (slug, name, active, provider_sport) values
  ('football','Football / Soccer',true,'Soccer'),
  ('basketball','Basketball',true,'Basketball'),
  ('tennis','Tennis',true,'Tennis'),
  ('cricket','Cricket',true,'Cricket'),
  ('hockey','Ice Hockey',true,'Ice Hockey'),
  ('american-football','American Football',true,'American Football'),
  ('baseball','Baseball',true,'Baseball'),
  ('formula-1','Formula 1',true,'Motorsport'),
  ('rugby','Rugby',true,'Rugby'),
  ('volleyball','Volleyball',true,'Volleyball'),
  ('golf','Golf',true,'Golf'),
  ('mma','MMA',true,'MMA'),
  ('boxing','Boxing',true,'Boxing'),
  ('athletics','Athletics',true,'Athletics'),
  ('cycling','Cycling',true,'Cycling'),
  ('handball','Handball',true,'Handball'),
  ('esports','Esports',true,'Esports')
on conflict (slug) do update set name = excluded.name, active = excluded.active, provider_sport = excluded.provider_sport;

insert into providers (slug, name, enabled, priority, documentation, live_data, limitations) values
  ('thesportsdb','TheSportsDB',true,2,'https://www.thesportsdb.com/docs/api','limited','Free tier limits apply (truncated league lists, search/live limits).'),
  ('openf1','OpenF1',true,1,'https://openf1.org/docs/','paid-access-required','Historical 2023+ free; real-time requires paid subscription.'),
  ('jolpica','Jolpica F1',true,1,'https://api.jolpi.ca/docs/','none','Historical/results source.'),
  ('nhl','NHL Official API',true,1,'https://api-web.nhle.com/v1/schedule/now','supported','NHL competitions only.'),
  ('mlb','MLB Stats API',true,1,'https://statsapi.mlb.com/docs/','supported','MLB/MiLB competitions only.'),
  ('api-football','API-Football',false,1,'https://www.api-football.com/documentation-v3','plan-dependent','Optional; enable by configuring its API key on the backend.')
on conflict (slug) do update set name = excluded.name, documentation = excluded.documentation, live_data = excluded.live_data, limitations = excluded.limitations;

insert into provider_sports (provider_slug, sport_slug, capabilities) values
  ('thesportsdb','football','{fixtures,results,standings,teams,players}'),
  ('thesportsdb','basketball','{fixtures,results,teams,players}'),
  ('thesportsdb','cricket','{fixtures,results,teams,players}'),
  ('thesportsdb','tennis','{fixtures,results,players}'),
  ('openf1','formula-1','{sessions,drivers,laps,pitstops}'),
  ('jolpica','formula-1','{races,results,standings,qualifying}'),
  ('nhl','hockey','{fixtures,results,live,standings}'),
  ('mlb','baseball','{fixtures,results,live,standings,teams}'),
  ('api-football','football','{live,events,lineups,statistics,top-scorers,transfers}')
on conflict do nothing;

alter table users enable row level security;
alter table user_sessions enable row level security;
alter table admin_logs enable row level security;

-- Deny anon access to account tables by default; the PHP backend uses a
-- server-side connection that bypasses these policies as table owner.
-- Guarded so the migration also runs on plain PostgreSQL (no anon role).
do $$
begin
  if exists (select 1 from pg_roles where rolname = 'anon') then
    drop policy if exists users_no_anon on users;
    create policy users_no_anon on users for all to anon using (false) with check (false);
    drop policy if exists sessions_no_anon on user_sessions;
    create policy sessions_no_anon on user_sessions for all to anon using (false) with check (false);
    drop policy if exists admin_logs_no_anon on admin_logs;
    create policy admin_logs_no_anon on admin_logs for all to anon using (false) with check (false);
  end if;
end $$;
