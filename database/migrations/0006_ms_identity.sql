-- Accounts come from MS: the project keeps the MS id, the display name, the plan key and the MS session.
-- email/password_hash stay for compatibility (email = MS id, password_hash = '').
ALTER TABLE users ADD COLUMN ms_uid VARCHAR(80) NULL;
ALTER TABLE users ADD COLUMN name VARCHAR(120) NOT NULL DEFAULT '';
ALTER TABLE users ADD COLUMN plan VARCHAR(40) NOT NULL DEFAULT 'user';
ALTER TABLE users ADD COLUMN ms_refresh VARCHAR(128) NULL;
ALTER TABLE users ADD COLUMN ms_checked_at BIGINT NOT NULL DEFAULT 0;
CREATE UNIQUE INDEX idx_users_ms_uid ON users (ms_uid);
