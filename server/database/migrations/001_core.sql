-- NEX SPORTS API — Supabase PostgreSQL core schema
-- Run in the Supabase SQL editor or via psql against the Supabase pooler.

create table if not exists users (
  id bigint generated always as identity primary key,
  name text not null,
  email text not null unique,
  password_hash text not null,
  role text not null default 'user' check (role in ('user','super_admin')),
  status text not null default 'active' check (status in ('active','suspended')),
  last_login_at timestamptz,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table if not exists user_sessions (
  id text primary key,
  user_id bigint not null references users(id) on delete cascade,
  ip_address text,
  user_agent text,
  expires_at timestamptz not null,
  created_at timestamptz not null default now()
);

create table if not exists sports (
  slug text primary key,
  name text not null,
  active boolean not null default false,
  provider_sport text,
  created_at timestamptz not null default now()
);

create table if not exists competitions (
  id bigint generated always as identity primary key,
  sport_slug text not null references sports(slug),
  name text not null,
  country text,
  badge_url text,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table if not exists seasons (
  id bigint generated always as identity primary key,
  competition_id bigint references competitions(id) on delete cascade,
  label text not null,
  starts_on date,
  ends_on date,
  unique (competition_id, label)
);

create table if not exists venues (
  id bigint generated always as identity primary key,
  name text not null,
  city text,
  country text,
  capacity int
);

create table if not exists teams (
  id bigint generated always as identity primary key,
  sport_slug text not null references sports(slug),
  name text not null,
  short_name text,
  badge_url text,
  country text,
  venue_id bigint references venues(id),
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table if not exists players (
  id bigint generated always as identity primary key,
  sport_slug text not null references sports(slug),
  team_id bigint references teams(id) on delete set null,
  name text not null,
  position text,
  nationality text,
  date_of_birth date,
  photo_url text,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table if not exists matches (
  id bigint generated always as identity primary key,
  sport_slug text not null references sports(slug),
  competition_id bigint references competitions(id) on delete set null,
  season_id bigint references seasons(id) on delete set null,
  home_team_id bigint references teams(id) on delete set null,
  away_team_id bigint references teams(id) on delete set null,
  home_score int,
  away_score int,
  status text not null default 'SCHEDULED',
  status_detail text,
  start_time timestamptz,
  venue text,
  source_provider text,
  provider_updated_at timestamptz,
  last_synced_at timestamptz,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table if not exists fixtures (
  id bigint generated always as identity primary key,
  match_id bigint not null references matches(id) on delete cascade,
  round text,
  unique (match_id)
);

create table if not exists match_events (
  id bigint generated always as identity primary key,
  match_id bigint not null references matches(id) on delete cascade,
  minute int,
  type text not null,
  team_id bigint references teams(id) on delete set null,
  player_id bigint references players(id) on delete set null,
  detail text,
  created_at timestamptz not null default now()
);

create table if not exists match_statistics (
  id bigint generated always as identity primary key,
  match_id bigint not null references matches(id) on delete cascade,
  team_id bigint references teams(id) on delete set null,
  stat_key text not null,
  stat_value text,
  unique (match_id, team_id, stat_key)
);

create table if not exists player_statistics (
  id bigint generated always as identity primary key,
  player_id bigint not null references players(id) on delete cascade,
  match_id bigint references matches(id) on delete cascade,
  stat_key text not null,
  stat_value text,
  unique (player_id, match_id, stat_key)
);

create table if not exists standings (
  id bigint generated always as identity primary key,
  competition_id bigint not null references competitions(id) on delete cascade,
  season_id bigint references seasons(id) on delete cascade,
  team_id bigint not null references teams(id) on delete cascade,
  rank int,
  played int, won int, drawn int, lost int,
  goals_for int, goals_against int, points int,
  form text,
  updated_at timestamptz not null default now(),
  unique (competition_id, season_id, team_id)
);

create table if not exists providers (
  slug text primary key,
  name text not null,
  enabled boolean not null default true,
  priority int not null default 1,
  documentation text,
  live_data text,
  limitations text,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table if not exists provider_sports (
  provider_slug text not null references providers(slug) on delete cascade,
  sport_slug text not null references sports(slug) on delete cascade,
  capabilities text[] not null default '{}',
  primary key (provider_slug, sport_slug)
);

create table if not exists provider_mappings (
  id bigint generated always as identity primary key,
  provider_slug text not null,
  entity_type text not null,
  external_id text not null,
  entity_id bigint not null,
  created_at timestamptz not null default now(),
  unique (provider_slug, entity_type, external_id)
);

create table if not exists provider_sync_logs (
  id bigint generated always as identity primary key,
  provider_slug text,
  sport_slug text,
  status text not null,
  records_processed int not null default 0,
  error text,
  started_at timestamptz,
  finished_at timestamptz,
  created_at timestamptz not null default now()
);

create table if not exists endpoint_registry (
  endpoint text primary key,
  enabled boolean not null default true,
  updated_at timestamptz not null default now()
);

create table if not exists system_settings (
  key text primary key,
  value text,
  updated_at timestamptz not null default now()
);

create table if not exists admin_logs (
  id bigint generated always as identity primary key,
  admin_id bigint references users(id) on delete set null,
  action text not null,
  target_type text,
  target_id bigint,
  details jsonb,
  created_at timestamptz not null default now()
);

create table if not exists cache_entries (
  key text primary key,
  value jsonb not null,
  expires_at timestamptz not null,
  created_at timestamptz not null default now()
);

create index if not exists idx_matches_sport_status on matches (sport_slug, status);
create index if not exists idx_matches_start_time on matches (start_time);
create index if not exists idx_teams_sport on teams (sport_slug);
create index if not exists idx_players_team on players (team_id);
create index if not exists idx_mappings_lookup on provider_mappings (provider_slug, entity_type, external_id);
create index if not exists idx_sync_logs_recent on provider_sync_logs (created_at desc);
create index if not exists idx_users_email on users (email);
