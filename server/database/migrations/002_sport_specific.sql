-- Sport-specific tables
create table if not exists football_match_statistics (
  match_id bigint primary key references matches(id) on delete cascade,
  possession_home int, possession_away int,
  shots_home int, shots_away int,
  shots_on_target_home int, shots_on_target_away int,
  corners_home int, corners_away int,
  fouls_home int, fouls_away int
);

create table if not exists basketball_match_statistics (
  match_id bigint primary key references matches(id) on delete cascade,
  quarter_scores jsonb,
  rebounds_home int, rebounds_away int,
  assists_home int, assists_away int
);

create table if not exists cricket_innings (
  id bigint generated always as identity primary key,
  match_id bigint not null references matches(id) on delete cascade,
  team_id bigint references teams(id) on delete set null,
  innings_number int not null,
  runs int, wickets int, overs numeric(5,1),
  unique (match_id, innings_number)
);

create table if not exists cricket_scorecards (
  id bigint generated always as identity primary key,
  match_id bigint not null references matches(id) on delete cascade,
  player_id bigint references players(id) on delete set null,
  runs int, balls int, fours int, sixes int,
  wickets int, overs_bowled numeric(5,1), runs_conceded int
);

create table if not exists tennis_set_scores (
  id bigint generated always as identity primary key,
  match_id bigint not null references matches(id) on delete cascade,
  set_number int not null,
  home_games int, away_games int,
  unique (match_id, set_number)
);

create table if not exists hockey_period_statistics (
  id bigint generated always as identity primary key,
  match_id bigint not null references matches(id) on delete cascade,
  period int not null,
  home_goals int, away_goals int, home_shots int, away_shots int,
  unique (match_id, period)
);

create table if not exists baseball_innings (
  id bigint generated always as identity primary key,
  match_id bigint not null references matches(id) on delete cascade,
  inning int not null,
  home_runs int, away_runs int, home_hits int, away_hits int,
  home_errors int, away_errors int,
  unique (match_id, inning)
);

create table if not exists motorsport_sessions (
  id bigint generated always as identity primary key,
  external_id text,
  meeting_name text,
  session_name text,
  circuit text,
  starts_at timestamptz,
  ends_at timestamptz,
  source_provider text
);

create table if not exists motorsport_results (
  id bigint generated always as identity primary key,
  session_id bigint references motorsport_sessions(id) on delete cascade,
  driver_name text,
  constructor_name text,
  position int,
  points numeric(6,1),
  status text
);
