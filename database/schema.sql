-- Scan AR — the whole database, in one file. There are no migrations: edit this file, then
-- `php bin/console db:install --fresh` (drops every table). The first request on an empty database builds it too.
-- Portable placeholders (MySQL / SQLite): {ID} {TEXT} {INT} {NOW} {ENGINE}. Foreign keys are INT UNSIGNED to match {ID}.

-- Accounts come from MS: the MS id, the display name, the plan key and the MS session.
-- email holds the MS id and password_hash stays empty (sign-in happens at MS).
CREATE TABLE users (
  id {ID},
  ms_uid VARCHAR(80) NOT NULL UNIQUE,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  name VARCHAR(120) NOT NULL DEFAULT '',
  plan VARCHAR(40) NOT NULL DEFAULT 'user',
  ms_refresh VARCHAR(128) NULL,
  ms_checked_at BIGINT NOT NULL DEFAULT 0,
  created_at VARCHAR(19) NOT NULL
){ENGINE};

-- An AR target: its image and compiled .mind, an optional own 3D model (.glb), and one action button
-- (action_type: whatsapp, call, link, review, map, email, contact, instagram, none; action_data: JSON).
-- is_public lists it in Explore.
CREATE TABLE targets (
  id {ID},
  user_id INT UNSIGNED NOT NULL,
  slug VARCHAR(32) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  greeting VARCHAR(60) NOT NULL,
  model VARCHAR(20) NOT NULL,
  image_path VARCHAR(100) NOT NULL,
  mind_path VARCHAR(100) NOT NULL,
  model_path VARCHAR(100) NULL,
  action_type VARCHAR(20) NOT NULL DEFAULT 'whatsapp',
  action_label VARCHAR(40) NOT NULL DEFAULT '',
  action_data {TEXT} NULL,
  is_public {INT} NOT NULL DEFAULT 0,
  public_title VARCHAR(60) NOT NULL DEFAULT '',
  public_text VARCHAR(160) NOT NULL DEFAULT '',
  created_at VARCHAR(19) NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
){ENGINE};
CREATE INDEX idx_targets_user ON targets (user_id);
CREATE INDEX idx_targets_public ON targets (is_public, id);

-- Visits and button presses per target per day.
CREATE TABLE target_stats (
  id {ID},
  target_id INT UNSIGNED NOT NULL,
  day VARCHAR(10) NOT NULL,
  scans {INT} NOT NULL DEFAULT 0,
  orders {INT} NOT NULL DEFAULT 0,
  UNIQUE (target_id, day),
  FOREIGN KEY (target_id) REFERENCES targets (id) ON DELETE CASCADE
){ENGINE};

CREATE TABLE rate_limits (
  id {ID},
  bucket VARCHAR(100) NOT NULL UNIQUE,
  hits {INT} NOT NULL,
  expires_at {INT} NOT NULL
){ENGINE};
