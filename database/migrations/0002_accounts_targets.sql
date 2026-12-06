-- Accounts (created by the administrator only), their AR targets, and rate-limit counters.
CREATE TABLE IF NOT EXISTS users (
  id {ID},
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at VARCHAR(19) NOT NULL
){ENGINE};

CREATE TABLE IF NOT EXISTS targets (
  id {ID},
  user_id {INT} NOT NULL,
  slug VARCHAR(32) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  greeting VARCHAR(60) NOT NULL,
  model VARCHAR(20) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  order_text VARCHAR(200) NOT NULL,
  image_path VARCHAR(100) NOT NULL,
  mind_path VARCHAR(100) NOT NULL,
  created_at VARCHAR(19) NOT NULL
){ENGINE};

CREATE INDEX idx_targets_user ON targets (user_id);

CREATE TABLE IF NOT EXISTS rate_limits (
  id {ID},
  bucket VARCHAR(100) NOT NULL UNIQUE,
  hits {INT} NOT NULL,
  expires_at {INT} NOT NULL
){ENGINE};
